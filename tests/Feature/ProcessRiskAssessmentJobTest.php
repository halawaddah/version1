<?php

namespace Tests\Feature;

use App\Jobs\ProcessRiskAssessment;
use App\Models\AiModelConfig;
use App\Models\Integration;
use App\Models\Project;
use App\Models\PromptTemplate;
use App\Models\RiskAssessment;
use App\Models\RiskDimensionResult;
use App\Models\UserStory;
use App\Services\AI\LlmAnalysisService;
use Illuminate\Contracts\Queue\Job as QueueJobContract;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Mockery;
use RuntimeException;
use Tests\TestCase;

class ProcessRiskAssessmentJobTest extends TestCase
{
    use RefreshDatabase;

    public function test_job_processes_existing_assessment_without_creating_duplicate(): void
    {
        $integration = Integration::create([
            'name' => 'NFR02 Test Taiga',
            'provider' => 'taiga',
        ]);

        $project = Project::create([
            'integration_id' => $integration->id,
            'external_id' => 'NFR02-P1',
            'name' => 'NFR02 Test Project',
        ]);

        $story = UserStory::create([
            'integration_id' => $integration->id,
            'project_id' => $project->id,
            'external_id' => 'NFR02-US1',
            'subject' => 'Secure User Login',
            'description' => 'Users must log in securely.',
            'status' => 'New',
        ]);

        $model = AiModelConfig::create([
            'name' => 'NFR02 Test Model',
            'provider' => 'gemini',
            'model' => 'test-model',
            'is_active' => true,
        ]);

        $template = PromptTemplate::create([
            'name' => 'NFR02 Test Template',
            'slug' => 'nfr02-test-template',
            'is_active' => true,
        ]);

        $versionOne = $template->versions()->create([
            'version' => 1,
            'content' => 'Version One: {{user_story_title}}',
        ]);

        $assessment = RiskAssessment::create([
            'user_story_id' => $story->id,
            'ai_model_config_id' => $model->id,
            'prompt_template_version_id' => $versionOne->id,
            'prompt_version' => 1,
            'status' => 'processing',
        ]);

        // The queued assessment must retain its original prompt version.
        $template->versions()->create([
            'version' => 2,
            'content' => 'Version Two: {{user_story_title}}',
        ]);

        $dimensions = [];

        foreach (RiskDimensionResult::DIMENSIONS as $dimension) {
            $dimensions[$dimension] =
                'The requirement needs additional clarification.';
        }

        $analysis = [
            'identified_risks' => [
                [
                    'type' => 'Requirement Ambiguity',
                    'description' =>
                        'The login failure handling is not specified.',
                    'technical_details' =>
                        'The expected response to failed login is unclear.',
                ],
            ],
            'risk_dimensions' => $dimensions,
            'ai_explanation' =>
                'The assessment identifies missing login failure requirements.',
        ];

        $this->mock(
            LlmAnalysisService::class,
            function ($mock) use ($model, $analysis) {
                $mock->shouldReceive('analyze')
                    ->once()
                    ->withArgs(
                        fn ($config, $prompt) =>
                            $config->id === $model->id
                            && str_contains(
                                $prompt,
                                'Version One: Secure User Login'
                            )
                            && ! str_contains(
                                $prompt,
                                'Version Two'
                            )
                    )
                    ->andReturn($analysis);
            }
        );

        $job = new ProcessRiskAssessment($assessment->id);

        app()->call([$job, 'handle']);

        $assessment->refresh();

        $this->assertSame('completed', $assessment->status);

        $this->assertSame(
            $versionOne->id,
            $assessment->prompt_template_version_id
        );

        $this->assertDatabaseCount('risk_assessments', 1);

        $this->assertCount(
            1,
            $assessment->findings
        );

        $this->assertCount(
            6,
            $assessment->dimensionResults
        );

        $this->assertNotNull($assessment->analyzed_at);

        // NFR-03.2: Verify idempotency after successful processing.
        $originalFindingIds = $assessment->findings
            ->pluck('id')
            ->all();

        $originalDimensionIds = $assessment->dimensionResults
            ->pluck('id')
            ->all();

        $originalAnalyzedAt = $assessment->analyzed_at;

        // A second execution must not call AI again or duplicate records.
        app()->call([$job, 'handle']);

        $assessment->refresh();

        $this->assertSame('completed', $assessment->status);
        $this->assertDatabaseCount('risk_assessments', 1);
        $this->assertDatabaseCount('risk_findings', 1);
        $this->assertDatabaseCount('risk_dimension_results', 6);

        $this->assertSame(
            $originalFindingIds,
            $assessment->findings->pluck('id')->all()
        );

        $this->assertSame(
            $originalDimensionIds,
            $assessment->dimensionResults->pluck('id')->all()
        );

        $this->assertEquals(
            $originalAnalyzedAt,
            $assessment->analyzed_at
        );
    }

    public function test_ai_failure_marks_assessment_failed_without_partial_results(): void
    {
        $assessment = $this->createAssessment('processing');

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

        $job = new ProcessRiskAssessment($assessment->id);

        try {
            app()->call([$job, 'handle']);

            $this->fail(
                'The job should propagate the AI failure.'
            );
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Simulated AI failure',
                $exception->getMessage()
            );
        }

        $assessment->refresh();

        $this->assertSame('failed', $assessment->status);
        $this->assertNull($assessment->analyzed_at);
        $this->assertNull($assessment->raw_response);

        $this->assertDatabaseCount('risk_assessments', 1);
        $this->assertDatabaseCount('risk_findings', 0);
        $this->assertDatabaseCount('risk_dimension_results', 0);
    }

    public function test_completed_assessment_is_not_processed_again(): void
    {
        $assessment = $this->createAssessment('completed');

        $this->mock(
            LlmAnalysisService::class,
            function ($mock) {
                $mock->shouldNotReceive('analyze');
            }
        );

        $job = new ProcessRiskAssessment($assessment->id);

        app()->call([$job, 'handle']);
        app()->call([$job, 'handle']);

        $assessment->refresh();

        $this->assertSame('completed', $assessment->status);
        $this->assertDatabaseCount('risk_assessments', 1);
        $this->assertDatabaseCount('risk_findings', 0);
        $this->assertDatabaseCount('risk_dimension_results', 0);
    }

    public function test_failed_callback_marks_processing_assessment_failed(): void
    {
        $assessment = $this->createAssessment('processing');

        $job = new ProcessRiskAssessment($assessment->id);

        $job->failed(
            new RuntimeException('Queue execution failed')
        );

        $assessment->refresh();

        $this->assertSame('failed', $assessment->status);
        $this->assertDatabaseCount('risk_assessments', 1);
    }

    public function test_job_does_not_process_assessment_when_lock_is_held(): void
    {
        $assessment = $this->createAssessment('processing');

        $this->mock(
            LlmAnalysisService::class,
            function ($mock) {
                $mock->shouldNotReceive('analyze');
            }
        );

        $lock = Cache::lock(
            "risk-assessment:{$assessment->id}",
            230
        );

        $this->assertTrue($lock->get());

        try {
            $job = new ProcessRiskAssessment($assessment->id);

            app()->call([$job, 'handle']);

            $assessment->refresh();

            $this->assertSame(
                'processing',
                $assessment->status
            );

            $this->assertDatabaseCount('risk_assessments', 1);
            $this->assertDatabaseCount('risk_findings', 0);
            $this->assertDatabaseCount('risk_dimension_results', 0);
        } finally {
            $lock->release();
        }
    }

    public function test_job_is_released_with_delay_when_lock_is_held(): void
    {
        $assessment = $this->createAssessment('processing');

        // AI must not run while the assessment is locked.
        $this->mock(
            LlmAnalysisService::class,
            function ($mock) {
                $mock->shouldNotReceive('analyze');
            }
        );

        // Simulate the underlying Laravel queue job.
        $queueJob = Mockery::mock(QueueJobContract::class);

        $queueJob->shouldReceive('release')
            ->once()
            ->with(5);

        $job = new ProcessRiskAssessment($assessment->id);

        // Connect the job to the mocked queue implementation.
        $job->setJob($queueJob);

        $lock = Cache::lock(
            "risk-assessment:{$assessment->id}",
            230
        );

        $this->assertTrue($lock->get());

        try {
            app()->call([$job, 'handle']);

            $assessment->refresh();

            $this->assertSame(
                'processing',
                $assessment->status
            );

            $this->assertDatabaseCount('risk_assessments', 1);
            $this->assertDatabaseCount('risk_findings', 0);
            $this->assertDatabaseCount('risk_dimension_results', 0);
        } finally {
            $lock->release();
        }
    }

    /**
     * Create a valid assessment for queue behavior tests.
     */
    private function createAssessment(
        string $status
    ): RiskAssessment {
        $integration = Integration::create([
            'name' => 'NFR02 Fixture Integration',
            'provider' => 'taiga',
        ]);

        $project = Project::create([
            'integration_id' => $integration->id,
            'external_id' => 'NFR02-FIXTURE-P1',
            'name' => 'NFR02 Fixture Project',
        ]);

        $story = UserStory::create([
            'integration_id' => $integration->id,
            'project_id' => $project->id,
            'external_id' => 'NFR02-FIXTURE-US1',
            'subject' => 'Secure User Login',
            'description' => 'Users must log in securely.',
            'status' => 'New',
        ]);

        $model = AiModelConfig::create([
            'name' => 'NFR02 Fixture Model',
            'provider' => 'gemini',
            'model' => 'test-model',
            'is_active' => true,
        ]);

        $template = PromptTemplate::create([
            'name' => 'NFR02 Fixture Template',
            'slug' => 'nfr02-fixture-template',
            'is_active' => true,
        ]);

        $version = $template->versions()->create([
            'version' => 1,
            'content' => 'Analyze {{user_story_title}}',
        ]);

        return RiskAssessment::create([
            'user_story_id' => $story->id,
            'ai_model_config_id' => $model->id,
            'prompt_template_version_id' => $version->id,
            'prompt_version' => 1,
            'status' => $status,
        ]);
    }
}
