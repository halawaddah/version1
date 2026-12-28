<?php

namespace Tests\Feature;

use App\DTOs\UserStoryData;
use App\Models\AiModelConfig;
use App\Models\Integration;
use App\Models\Project;
use App\Models\PromptTemplate;
use App\Models\PromptTemplateVersion;
use App\Models\RiskAssessment;
use App\Models\RiskDimensionResult;
use App\Models\UserStory;
use App\Services\AI\LlmAnalysisService;
use App\Services\AI\RiskAssessmentService;
use App\Services\UserStorySyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class RiskAssessmentServiceTest extends TestCase
{
    use RefreshDatabase;

    private UserStory $story;
    private AiModelConfig $aiConfig;
    private PromptTemplate $template;

    protected function setUp(): void
    {
        parent::setUp();

        $integration = Integration::create([
            'name' => 'Test Taiga',
            'provider' => 'taiga',
        ]);

        Project::create([
            'integration_id' => $integration->id,
            'external_id' => '100',
            'name' => 'Risk Assessment Tool',
        ]);

        $this->story = app(UserStorySyncService::class)->sync(
            $integration,
            new UserStoryData(
                externalId: '15',
                externalProjectId: '100',
                subject: 'Secure User Login',
                description: 'Users must be able to log in.',
                status: 'New',
            )
        );

        $this->aiConfig = AiModelConfig::create([
            'name' => 'Test Gemini',
            'provider' => 'gemini',
            'model' => 'test-model',
            'is_active' => true,
        ]);

        $this->template = PromptTemplate::create([
            'name' => 'User Story Risk Analysis',
            'slug' => 'user-story-risk-analysis',
            'is_active' => true,
        ]);

        PromptTemplateVersion::create([
            'prompt_template_id' => $this->template->id,
            'version' => 1,
            'content' =>
                'Analyze: {{user_story_title}}. ' .
                '{{user_story_description}}',
        ]);
    }

    private function validAnalysis(): array
    {
        $dimensions = [];

        foreach (RiskDimensionResult::DIMENSIONS as $dimension) {
            $dimensions[$dimension] =
                'The User Story contains requirements that need further clarification.';
        }

        return [
            'identified_risks' => [
                [
                    'type' => 'Requirement Ambiguity',
                    'description' =>
                        'The login failure behavior is not specified.',
                    'technical_details' =>
                        'Expected failure handling is unclear.',
                ],
            ],
            'risk_dimensions' => $dimensions,
            'ai_explanation' =>
                'The assessment identifies uncertainties based on the supplied User Story.',
        ];
    }

    private function mockAnalysis(
        int $times = 1
    ): void {
        $result = $this->validAnalysis();

        $this->mock(
            LlmAnalysisService::class,
            function ($mock) use ($times, $result) {
                $mock->shouldReceive('analyze')
                    ->times($times)
                    ->andReturn($result);
            }
        );
    }

    public function test_it_uses_the_selected_active_model(): void
    {
        $secondModel = AiModelConfig::create([
            'name' => 'Test OpenAI',
            'provider' => 'openai',
            'model' => 'test-openai-model',
            'is_active' => true,
        ]);

        $this->mock(
            LlmAnalysisService::class,
            function ($mock) use ($secondModel) {
                $mock->shouldReceive('analyze')
                    ->once()
                    ->withArgs(function ($config, $prompt) use ($secondModel) {
                        return $config->id === $secondModel->id
                            && str_contains($prompt, 'Secure User Login');
                    })
                    ->andReturn($this->validAnalysis());
            }
        );

        $assessment = app(RiskAssessmentService::class)
            ->analyze($this->story, null, $secondModel->id);

        $this->assertSame(
            $secondModel->id,
            $assessment->ai_model_config_id
        );

        $this->assertSame('completed', $assessment->status);
    }

    public function test_it_rejects_an_inactive_model(): void
    {
        $this->aiConfig->update([
            'is_active' => false,
        ]);

        $this->expectException(RuntimeException::class);

        try {
            app(RiskAssessmentService::class)
                ->analyze($this->story, null, $this->aiConfig->id);
        } finally {
            $this->assertDatabaseCount('risk_assessments', 0);
        }
    }

    public function test_it_rejects_a_missing_model(): void
    {
        $this->expectException(RuntimeException::class);

        try {
            app(RiskAssessmentService::class)
                ->analyze($this->story, null, 999999);
        } finally {
            $this->assertDatabaseCount('risk_assessments', 0);
        }
    }

    public function test_it_saves_findings_and_six_dimensions(): void
    {
        $this->mockAnalysis();

        $assessment = app(RiskAssessmentService::class)
            ->analyze($this->story, null, $this->aiConfig->id);

        $this->assertSame('completed', $assessment->status);

        $this->assertCount(1, $assessment->findings);

        $this->assertCount(6, $assessment->dimensionResults);

        $this->assertSame(
            'Requirement Ambiguity',
            $assessment->findings->first()->type
        );

        $this->assertEqualsCanonicalizing(
            RiskDimensionResult::DIMENSIONS,
            $assessment->dimensionResults
                ->pluck('dimension')
                ->all()
        );

        $this->assertNotNull($assessment->analyzed_at);
        $this->assertNotEmpty($assessment->ai_explanation);
        $this->assertIsArray($assessment->raw_response);
    }

    public function test_it_persists_scores_and_classifies_severity(): void
    {
        $analysis = $this->validAnalysis();
        $analysis['identified_risks'][0]['probability'] = 4;
        $analysis['identified_risks'][0]['impact'] = 5;
        $analysis['identified_risks'][0]['scoring_evidence'] =
            'The user story lacks specified failure handling.';

        $this->mock(
            LlmAnalysisService::class,
            function ($mock) use ($analysis) {
                $mock->shouldReceive('analyze')
                    ->once()
                    ->andReturn($analysis);
            }
        );

        $assessment = app(RiskAssessmentService::class)
            ->analyze($this->story);

        $finding = $assessment->findings->first();

        $this->assertSame(4, $finding->probability);
        $this->assertSame(5, $finding->impact);
        $this->assertSame(20, $finding->risk_score);
        $this->assertSame('Critical', $finding->severity);

        $this->assertDatabaseHas('risk_findings', [
            'id' => $finding->id,
            'risk_score' => 20,
            'severity' => 'Critical',
        ]);
    }

    public function test_legacy_unscored_findings_remain_unscored(): void
    {
        $this->mockAnalysis();

        $assessment = app(RiskAssessmentService::class)
            ->analyze($this->story);

        $finding = $assessment->findings->first();

        $this->assertNull($finding->probability);
        $this->assertNull($finding->impact);
        $this->assertNull($finding->risk_score);
        $this->assertNull($finding->severity);
    }

    public function test_it_preserves_previous_assessments(): void
    {
        $this->mockAnalysis(2);

        $service = app(RiskAssessmentService::class);

        $first = $service->analyze(
            $this->story,
            null,
            $this->aiConfig->id
        );

        $second = $service->analyze(
            $this->story,
            null,
            $this->aiConfig->id
        );

        $this->assertNotEquals($first->id, $second->id);

        $this->assertDatabaseCount('risk_assessments', 2);

        $this->assertDatabaseHas('risk_assessments', [
            'id' => $first->id,
            'user_story_id' => $this->story->id,
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('risk_assessments', [
            'id' => $second->id,
            'user_story_id' => $this->story->id,
            'status' => 'completed',
        ]);
    }

    public function test_it_uses_the_latest_prompt_version(): void
    {
        $versionTwo = PromptTemplateVersion::create([
            'prompt_template_id' => $this->template->id,
            'version' => 2,
            'content' => 'Version Two: {{user_story_title}}',
        ]);

        $this->mock(
            LlmAnalysisService::class,
            function ($mock) {
                $mock->shouldReceive('analyze')
                    ->once()
                    ->withArgs(function ($config, $prompt) {
                        return str_contains(
                            $prompt,
                            'Version Two: Secure User Login'
                        );
                    })
                    ->andReturn($this->validAnalysis());
            }
        );

        $assessment = app(RiskAssessmentService::class)
            ->analyze($this->story, null, $this->aiConfig->id);

        $this->assertSame(2, $assessment->prompt_version);

        $this->assertSame(
            $versionTwo->id,
            $assessment->prompt_template_version_id
        );
    }

    public function test_it_marks_assessment_as_failed_when_ai_fails(): void
    {
        $this->mock(
            LlmAnalysisService::class,
            function ($mock) {
                $mock->shouldReceive('analyze')
                    ->once()
                    ->andThrow(
                        new RuntimeException('Simulated AI failure')
                    );
            }
        );

        try {
            app(RiskAssessmentService::class)
                ->analyze($this->story, null, $this->aiConfig->id);

            $this->fail('Expected AI failure was not thrown.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Simulated AI failure',
                $exception->getMessage()
            );
        }

        $this->assertDatabaseHas('risk_assessments', [
            'user_story_id' => $this->story->id,
            'status' => 'failed',
        ]);

        $this->assertDatabaseCount('risk_findings', 0);
        $this->assertDatabaseCount('risk_dimension_results', 0);
    }

    /**
     * NFR-03.1: Verify transaction rollback when persistence
     * fails after some results have already been inserted.
     */
    public function test_transaction_rolls_back_all_results_when_dimension_persistence_fails(): void
    {
        $this->mockAnalysis();

        $dimensionInsertions = 0;
        $failureTriggered = false;

        // Simulate a database persistence failure when saving
        // the second dimension, after the first dimension
        // and the risk finding have been inserted.
        RiskDimensionResult::creating(
            function (RiskDimensionResult $result) use (
                &$dimensionInsertions,
                &$failureTriggered
            ): void {
                $dimensionInsertions++;

                if ($dimensionInsertions === 2) {
                    $failureTriggered = true;

                    throw new RuntimeException(
                        'Simulated dimension persistence failure'
                    );
                }
            }
        );

        try {
            app(RiskAssessmentService::class)
                ->analyze(
                    $this->story,
                    null,
                    $this->aiConfig->id
                );

            $this->fail(
                'Expected persistence failure was not thrown.'
            );
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Simulated dimension persistence failure',
                $exception->getMessage()
            );
        }

        $this->assertTrue(
            $failureTriggered,
            'The failure must occur during dimension persistence.'
        );

        $this->assertSame(
            2,
            $dimensionInsertions
        );

        $assessment = RiskAssessment::query()
            ->where('user_story_id', $this->story->id)
            ->sole();

        // The assessment record remains for traceability.
        $this->assertDatabaseCount('risk_assessments', 1);
        $this->assertSame('failed', $assessment->status);

        // The completed state and AI metadata must roll back.
        $this->assertNull($assessment->raw_response);
        $this->assertNull($assessment->ai_explanation);
        $this->assertNull($assessment->analyzed_at);

        // No partially inserted findings or dimensions may remain.
        $this->assertDatabaseMissing('risk_findings', [
            'risk_assessment_id' => $assessment->id,
        ]);

        $this->assertDatabaseMissing('risk_dimension_results', [
            'risk_assessment_id' => $assessment->id,
        ]);
    }

    public function test_it_rejects_an_inactive_prompt_template(): void
    {
        $this->template->update([
            'is_active' => false,
        ]);

        $this->expectException(RuntimeException::class);

        try {
            app(RiskAssessmentService::class)
                ->analyze($this->story, null, $this->aiConfig->id);
        } finally {
            $this->assertDatabaseCount('risk_assessments', 0);
        }
    }

    public function test_it_uses_selected_template_and_its_latest_version(): void
    {
        $selected = PromptTemplate::create([
            'name' => 'Security Prompt',
            'slug' => 'security-prompt',
            'is_active' => true,
        ]);

        $selected->versions()->create([
            'version' => 1,
            'content' => 'Old prompt',
        ]);

        $newVersion = $selected->versions()->create([
            'version' => 2,
            'content' => 'Security template: {{user_story_title}}',
        ]);

        $this->mock(
            LlmAnalysisService::class,
            function ($mock) {
                $mock->shouldReceive('analyze')
                    ->once()
                    ->withArgs(
                        fn ($config, $prompt) =>
                            str_contains(
                                $prompt,
                                'Security template: Secure User Login'
                            )
                    )
                    ->andReturn($this->validAnalysis());
            }
        );

        $assessment = app(RiskAssessmentService::class)->analyze(
            $this->story,
            null,
            $this->aiConfig->id,
            $selected->id
        );

        $this->assertSame(
            $newVersion->id,
            $assessment->prompt_template_version_id
        );

        $this->assertSame(2, $assessment->prompt_version);

        $this->assertSame(
            $selected->id,
            $assessment->promptTemplateVersion->prompt_template_id
        );
    }

    public function test_it_rejects_an_inactive_selected_template(): void
    {
        $selected = PromptTemplate::create([
            'name' => 'Inactive Prompt',
            'slug' => 'inactive-prompt',
            'is_active' => false,
        ]);

        $selected->versions()->create([
            'version' => 1,
            'content' => 'Unused',
        ]);

        $this->expectException(RuntimeException::class);

        try {
            app(RiskAssessmentService::class)->analyze(
                $this->story,
                null,
                $this->aiConfig->id,
                $selected->id
            );
        } finally {
            $this->assertDatabaseCount('risk_assessments', 0);
        }
    }

    public function test_it_rejects_selected_template_without_versions(): void
    {
        $selected = PromptTemplate::create([
            'name' => 'Empty Prompt',
            'slug' => 'empty-prompt',
            'is_active' => true,
        ]);

        $this->expectException(RuntimeException::class);

        try {
            app(RiskAssessmentService::class)->analyze(
                $this->story,
                null,
                $this->aiConfig->id,
                $selected->id
            );
        } finally {
            $this->assertDatabaseCount('risk_assessments', 0);
        }
    }
}
