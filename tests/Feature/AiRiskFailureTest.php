<?php

namespace Tests\Feature;

use App\Models\AiModelConfig;
use App\Models\RiskAssessment;
use App\Models\UserStory;
use App\Services\AI\Contracts\LlmProviderInterface;
use App\Services\AI\LlmAnalysisService;
use App\Services\AI\LlmProviderManager;
use App\Services\AI\LlmResponseValidator;
use App\Services\AI\PromptBuilder;
use App\Services\AI\RiskAssessmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\TestCase;
use Throwable;

class AiRiskFailureTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = 'https://api.openai.test/v1/responses';

    public function test_timeout_marks_assessment_failed_without_saving_partial_results(): void
    {
        [$story, $exception] = $this->runAssessmentWith(
            static function () {
                throw new ConnectionException('Simulated timeout');
            }
        );

        $this->assertInstanceOf(ConnectionException::class, $exception);
        $this->assertNoPartialResults($story);
    }

    public function test_token_limit_response_is_rejected_without_saving_partial_results(): void
    {
        [$story, $exception] = $this->runAssessmentWith(
            Http::response([
                'status' => 'incomplete',
                'incomplete_details' => [
                    'reason' => 'max_output_tokens',
                ],
                'output_text' => json_encode($this->validAssessment()),
            ], 200)
        );

        $this->assertInstanceOf(RuntimeException::class, $exception);
        $this->assertSame(
            'OpenAI API response is incomplete.',
            $exception->getMessage()
        );

        $this->assertNoPartialResults($story);
    }

    public function test_malformed_json_is_rejected_without_saving_partial_results(): void
    {
        [$story, $exception] = $this->runAssessmentWith(
            Http::response([
                'status' => 'completed',
                'output_text' => '{"identified_risks":',
            ], 200)
        );

        $this->assertInstanceOf(RuntimeException::class, $exception);
        $this->assertSame(
            'The OpenAI API returned invalid JSON.',
            $exception->getMessage()
        );

        $this->assertNoPartialResults($story);
    }

    public function test_schema_invalid_response_is_rejected_without_saving_partial_results(): void
    {
        [$story, $exception] = $this->runAssessmentWith(
            Http::response([
                'status' => 'completed',
                'output_text' => json_encode([
                    'identified_risks' => [],
                    'risk_dimensions' => [],
                    'ai_explanation' => 'This response is deliberately missing the required dimensions.',
                ]),
            ], 200)
        );

        $this->assertInstanceOf(ValidationException::class, $exception);
        $this->assertNoPartialResults($story);
    }

    /**
     * @return array{0: UserStory, 1: Throwable}
     */
    private function runAssessmentWith(mixed $fakeResponse): array
    {
        Http::fake([
            self::ENDPOINT => $fakeResponse,
        ]);

        $story = UserStory::forceCreate([
            'subject' => 'As a user, I want to review a risk assessment.',
        ]);

        $aiConfig = AiModelConfig::forceCreate([
            'name' => 'Test OpenAI',
            'provider' => 'openai',
            'model' => 'test-model',
            'base_url' => 'https://api.openai.test/v1',
            'api_key' => 'test-api-key',
            'request_parameters' => [
                'timeout' => 1,
                'max_output_tokens' => 100,
            ],
            'is_active' => true,
        ]);

        $templateId = DB::table('prompt_templates')->insertGetId([
            'name' => 'User Story Risk Analysis',
            'slug' => 'user-story-risk-analysis',
            'is_active' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        DB::table('prompt_template_versions')->insert([
            'prompt_template_id' => $templateId,
            'version' => 1,
            'content' => 'Analyze the supplied user story.',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $promptBuilder = \Mockery::mock(PromptBuilder::class);
        $promptBuilder
            ->shouldReceive('build')
            ->once()
            ->andReturn('Analyze this user story.');

        $analysisService = new LlmAnalysisService(
            new LlmProviderManager(),
            new LlmResponseValidator()
        );

        $service = new RiskAssessmentService(
            $promptBuilder,
            $analysisService,
            new \App\Services\RiskScoringService()
        );

        $exception = null;

        try {
            $service->analyze($story, aiModelConfigId: $aiConfig->id);
        } catch (Throwable $caught) {
            $exception = $caught;
        }

        $this->assertNotNull($exception, 'The invalid AI response should cause an exception.');

        return [$story, $exception];
    }

    private function assertNoPartialResults(UserStory $story): void
    {
        $assessment = RiskAssessment::query()
            ->where('user_story_id', $story->id)
            ->firstOrFail();

        $this->assertSame('failed', $assessment->status);
        $this->assertNull($assessment->raw_response);
        $this->assertNull($assessment->ai_explanation);

        $this->assertDatabaseMissing('risk_findings', [
            'risk_assessment_id' => $assessment->id,
        ]);

        $this->assertDatabaseMissing('risk_dimension_results', [
            'risk_assessment_id' => $assessment->id,
        ]);
    }

    private function validAssessment(): array
    {
        $analysis = 'This dimension needs clarification because the story does not provide enough detail.';

        return [
            'identified_risks' => [],
            'risk_dimensions' => [
                'technical_complexity' => $analysis,
                'requirement_clarity' => $analysis,
                'dependency_risk' => $analysis,
                'security_risk' => $analysis,
                'performance_risk' => $analysis,
                'business_impact' => $analysis,
            ],
            'ai_explanation' => 'This is a valid structured explanation for testing.',
        ];
    }
}