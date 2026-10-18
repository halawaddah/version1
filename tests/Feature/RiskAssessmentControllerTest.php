<?php

namespace Tests\Feature;

use App\DTOs\UserStoryData;
use App\Models\AiModelConfig;
use App\Models\Integration;
use App\Models\Permission;
use App\Models\PromptTemplate;
use App\Models\Project;
use App\Models\RiskAssessment;
use App\Models\Role;
use App\Models\User;
use App\Models\UserStory;
use App\Services\AI\RiskAssessmentService;
use App\Services\UserStorySyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class RiskAssessmentControllerTest extends TestCase
{
    use RefreshDatabase;

    private UserStory $story;
    private AiModelConfig $aiModel;
    private PromptTemplate $promptTemplate;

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

        $this->story = app(UserStorySyncService::class)
            ->sync(
                $integration,
                new UserStoryData(
                    externalId: '15',
                    externalProjectId: '100',
                    subject: 'Secure User Login',
                    description: 'Users must be able to log in.',
                    status: 'New',
                )
            );

        $this->promptTemplate = PromptTemplate::create([
            'name' => 'User Story Risk Analysis',
            'slug' => 'user-story-risk-analysis',
            'is_active' => true,
        ]);
        $this->promptTemplate->versions()->create([
            'version' => 1,
            'content' => 'Analyze {{user_story_title}}',
        ]);

        $this->aiModel = AiModelConfig::create([
            'name' => 'Test Gemini',
            'provider' => 'gemini',
            'model' => 'test-model',
            'is_active' => true,
        ]);
    }

    private function createUser(
        bool $canRunAssessment
    ): User {
        $role = Role::create([
            'name' => $canRunAssessment
                ? 'Authorized Analyst'
                : 'Restricted Analyst',
            'slug' => $canRunAssessment
                ? 'authorized-analyst'
                : 'restricted-analyst',
            'description' => 'Test role.',
        ]);

        if ($canRunAssessment) {
            $permission = Permission::create([
                'name' => 'Run Risk Assessments',
                'slug' => 'risk-assessments.run',
                'description' => 'Run AI risk analysis.',
                'is_system' => true,
            ]);

            $role->permissions()->attach(
                $permission->id
            );
        }

        return User::factory()->create([
            'role' => $role->slug,
            'status' => 'active',
        ]);
    }

    public function test_authorized_user_can_run_assessment(): void
    {
        $user = $this->createUser(true);

        $assessment = RiskAssessment::create([
            'user_story_id' => $this->story->id,
            'ai_model_config_id' => $this->aiModel->id,
            'status' => 'completed',
        ]);

        $this->mock(
            RiskAssessmentService::class,
            function ($mock) use ($user, $assessment) {
                $mock->shouldReceive('analyze')
                    ->once()
                    ->withArgs(
                        fn ($story, $userId, $modelId, $templateId) =>
                            $story->id === $this->story->id
                            && $userId === $user->id
                            && $modelId === $this->aiModel->id
                            && $templateId === $this->promptTemplate->id
                    )
                    ->andReturn($assessment);
            }
        );

        $response = $this
            ->actingAs($user)
            ->post(
                route(
                    'risk-assessments.store',
                    $this->story
                ),
                [
                    'ai_model_config_id' => $this->aiModel->id,
                    'prompt_template_id' => $this->promptTemplate->id,
                ]
            );

        $response
            ->assertRedirect(
                route('user-stories.show', $this->story)
            )
            ->assertSessionHas(
                'success',
                "Risk assessment #{$assessment->id} completed successfully."
            );
    }

    public function test_unauthorized_user_cannot_run_assessment(): void
    {
        $user = $this->createUser(false);

        $response = $this
            ->actingAs($user)
            ->post(
                route(
                    'risk-assessments.store',
                    $this->story
                ),
                [
                    'ai_model_config_id' => $this->aiModel->id,
                    'prompt_template_id' => $this->promptTemplate->id,
                ]
            );

        $response->assertForbidden();

        $this->assertDatabaseCount('risk_assessments', 0);
    }

    public function test_guest_cannot_run_assessment(): void
    {
        $response = $this->post(
            route(
                'risk-assessments.store',
                $this->story
            ),
            [
                'ai_model_config_id' => $this->aiModel->id,
                    'prompt_template_id' => $this->promptTemplate->id,
            ]
        );

        $response->assertRedirect(
            route('login')
        );

        $this->assertDatabaseCount('risk_assessments', 0);
    }

    public function test_inactive_model_is_rejected(): void
    {
        $user = $this->createUser(true);

        $this->aiModel->update([
            'is_active' => false,
        ]);

        $response = $this
            ->actingAs($user)
            ->post(
                route(
                    'risk-assessments.store',
                    $this->story
                ),
                [
                    'ai_model_config_id' => $this->aiModel->id,
                    'prompt_template_id' => $this->promptTemplate->id,
                ]
            );

        $response->assertSessionHasErrors([
            'ai_model_config_id',
        ]);

        $this->assertDatabaseCount('risk_assessments', 0);
    }

    public function test_model_selection_is_required(): void
    {
        $user = $this->createUser(true);

        $response = $this
            ->actingAs($user)
            ->post(
                route(
                    'risk-assessments.store',
                    $this->story
                ),
                []
            );

        $response->assertSessionHasErrors([
            'ai_model_config_id',
        ]);

        $this->assertDatabaseCount('risk_assessments', 0);
    }

    public function test_analysis_failure_returns_error_message(): void
    {
        $user = $this->createUser(true);

        $this->mock(
            RiskAssessmentService::class,
            function ($mock) {
                $mock->shouldReceive('analyze')
                    ->once()
                    ->andThrow(
                        new RuntimeException(
                            'Simulated AI failure'
                        )
                    );
            }
        );

        $response = $this
            ->actingAs($user)
            ->post(
                route(
                    'risk-assessments.store',
                    $this->story
                ),
                [
                    'ai_model_config_id' => $this->aiModel->id,
                    'prompt_template_id' => $this->promptTemplate->id,
                ]
            );

        $response
            ->assertRedirect(
                route('user-stories.show', $this->story)
            )
            ->assertSessionHas(
                'error',
                'Risk assessment could not be completed. Please verify the AI configuration and try again.'
            );
    }
    public function test_prompt_template_selection_is_required(): void
    {
        $user = $this->createUser(true);
        $response = $this->actingAs($user)->post(
            route('risk-assessments.store', $this->story),
            ['ai_model_config_id' => $this->aiModel->id]
        );
        $response->assertSessionHasErrors(['prompt_template_id']);
        $this->assertDatabaseCount('risk_assessments', 0);
    }

    public function test_inactive_prompt_template_is_rejected(): void
    {
        $user = $this->createUser(true);
        $this->promptTemplate->update(['is_active' => false]);
        $response = $this->actingAs($user)->post(
            route('risk-assessments.store', $this->story),
            [
                'ai_model_config_id' => $this->aiModel->id,
                'prompt_template_id' => $this->promptTemplate->id,
            ]
        );
        $response->assertSessionHasErrors(['prompt_template_id']);
    }

    public function test_template_with_no_versions_is_rejected(): void
    {
        $user = $this->createUser(true);
        $empty = PromptTemplate::create([
            'name' => 'Empty Prompt', 'slug' => 'empty-prompt', 'is_active' => true,
        ]);
        $response = $this->actingAs($user)->post(
            route('risk-assessments.store', $this->story),
            [
                'ai_model_config_id' => $this->aiModel->id,
                'prompt_template_id' => $empty->id,
            ]
        );
        $response->assertSessionHasErrors(['prompt_template_id']);
        $this->assertDatabaseCount('risk_assessments', 0);
    }

}
