<?php

namespace Tests\Feature;

use App\DTOs\UserStoryData;
use App\Jobs\ProcessRiskAssessment;
use App\Models\AiModelConfig;
use App\Models\Integration;
use App\Models\Permission;
use App\Models\PromptTemplate;
use App\Models\Project;
use App\Models\RiskAssessment;
use App\Models\Role;
use App\Models\User;
use App\Services\AI\LlmAnalysisService;
use App\Services\UserStorySyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class Nfr02ResponseTimeTest extends TestCase
{
    use RefreshDatabase;

    /**
     * NFR-02:
     * The HTTP request must return within 8 seconds
     * while AI analysis runs asynchronously.
     */
    public function test_assessment_request_returns_within_eight_seconds(): void
    {
        Queue::fake();

        $integration = Integration::create([
            'name' => 'NFR02 Performance Integration',
            'provider' => 'taiga',
        ]);

        Project::create([
            'integration_id' => $integration->id,
            'external_id' => 'NFR02-PERF-P1',
            'name' => 'NFR02 Performance Project',
        ]);

        $story = app(UserStorySyncService::class)->sync(
            $integration,
            new UserStoryData(
                externalId: 'NFR02-PERF-US1',
                externalProjectId: 'NFR02-PERF-P1',
                subject: 'Secure User Login',
                description: 'Users must log in securely.',
                status: 'New',
            )
        );

        $model = AiModelConfig::create([
            'name' => 'NFR02 Performance Model',
            'provider' => 'gemini',
            'model' => 'test-model',
            'is_active' => true,
        ]);

        $template = PromptTemplate::create([
            'name' => 'NFR02 Performance Template',
            'slug' => 'nfr02-performance-template',
            'is_active' => true,
        ]);

        $template->versions()->create([
            'version' => 1,
            'content' => 'Analyze {{user_story_title}}',
        ]);

        $role = Role::create([
            'name' => 'NFR02 Performance Analyst',
            'slug' => 'nfr02-performance-analyst',
            'description' => 'Authorized risk assessment analyst.',
        ]);

        $permission = Permission::create([
            'name' => 'Run Risk Assessments',
            'slug' => 'risk-assessments.run',
            'description' => 'Run AI risk analysis.',
            'is_system' => true,
        ]);

        $role->permissions()->attach($permission->id);

        $user = User::factory()->create([
            'role' => $role->slug,
            'status' => 'active',
        ]);

        // The AI provider must never execute in the HTTP request.
        $this->mock(
            LlmAnalysisService::class,
            function ($mock) {
                $mock->shouldNotReceive('analyze');
            }
        );

        $this->actingAs($user);

        $samples = 5;
        $limitSeconds = 8.0;
        $durations = [];

        for ($i = 1; $i <= $samples; $i++) {
            $start = hrtime(true);

            $response = $this->post(
                route('risk-assessments.store', $story),
                [
                    'ai_model_config_id' => $model->id,
                    'prompt_template_id' => $template->id,
                ]
            );

            $elapsedSeconds = (hrtime(true) - $start) / 1_000_000_000;

            $durations[] = $elapsedSeconds;

            $response
                ->assertRedirect(
                    route('user-stories.show', $story)
                )
                ->assertSessionHas('success');

            $this->assertLessThanOrEqual(
                $limitSeconds,
                $elapsedSeconds,
                sprintf(
                    'NFR-02 failed: request %d took %.3f seconds.',
                    $i,
                    $elapsedSeconds
                )
            );
        }

        $average = array_sum($durations) / count($durations);
        $maximum = max($durations);

        fwrite(
            STDOUT,
            sprintf(
                "\nNFR-02 Assessment HTTP Response: "
                . "Average %.3f s | Maximum %.3f s | Samples %d\n",
                $average,
                $maximum,
                $samples
            )
        );

        // Each HTTP request must create exactly one assessment.
        $this->assertDatabaseCount(
            'risk_assessments',
            $samples
        );

        $this->assertSame(
            $samples,
            RiskAssessment::query()
                ->where('status', 'processing')
                ->count()
        );

        // All requests must enqueue a background job.
        Queue::assertPushed(
            ProcessRiskAssessment::class,
            $samples
        );

        $assessmentIds = RiskAssessment::query()
            ->pluck('id')
            ->all();

        Queue::assertPushed(
            ProcessRiskAssessment::class,
            function (ProcessRiskAssessment $job) use ($assessmentIds) {
                return in_array(
                    $job->assessmentId,
                    $assessmentIds,
                    true
                );
            }
        );

        // No AI results should exist before the worker executes.
        $this->assertDatabaseCount('risk_findings', 0);
        $this->assertDatabaseCount('risk_dimension_results', 0);
    }
}
