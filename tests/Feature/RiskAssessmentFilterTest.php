<?php

namespace Tests\Feature;

use App\Models\AiModelConfig;
use App\Models\Integration;
use App\Models\Permission;
use App\Models\Project;
use App\Models\RiskAssessment;
use App\Models\Role;
use App\Models\User;
use App\Models\UserStory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiskAssessmentFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $viewer;
    private Project $projectA;
    private Project $projectB;
    private UserStory $storyA;
    private UserStory $storyB;
    private AiModelConfig $modelA;
    private AiModelConfig $modelB;

    protected function setUp(): void
    {
        parent::setUp();

        $permission = Permission::create([
            'name' => 'View Risk Assessments',
            'slug' => 'risk-assessments.view',
            'description' => 'View risk assessment history.',
            'is_system' => true,
        ]);

        $role = Role::create([
            'name' => 'Risk History Viewer',
            'slug' => 'risk-history-viewer',
            'description' => 'Test-only viewer.',
        ]);
        $role->permissions()->attach($permission->id);

        $this->viewer = User::factory()->create([
            'role' => $role->slug,
            'status' => 'active',
        ]);

        $integration = Integration::create([
            'name' => 'Test Taiga',
            'provider' => 'taiga',
        ]);

        $this->projectA = Project::create([
            'integration_id' => $integration->id,
            'external_id' => 'project-100',
            'name' => 'Clinic Booking System',
        ]);
        $this->projectB = Project::create([
            'integration_id' => $integration->id,
            'external_id' => 'project-200',
            'name' => 'Retail Platform',
        ]);

        $this->storyA = UserStory::create([
            'integration_id' => $integration->id,
            'project_id' => $this->projectA->id,
            'external_id' => 'story-101',
            'subject' => 'Secure User Login',
            'description' => 'User login requirements.',
            'status' => 'New',
        ]);
        $this->storyB = UserStory::create([
            'integration_id' => $integration->id,
            'project_id' => $this->projectB->id,
            'external_id' => 'story-202',
            'subject' => 'Online Payment',
            'description' => 'Payment requirements.',
            'status' => 'New',
        ]);

        $this->modelA = AiModelConfig::create([
            'name' => 'Model Alpha',
            'provider' => 'openai',
            'model' => 'test-model-alpha',
            'is_active' => true,
        ]);
        $this->modelB = AiModelConfig::create([
            'name' => 'Model Beta',
            'provider' => 'gemini',
            'model' => 'test-model-beta',
            'is_active' => true,
        ]);
    }

    private function assessment(
        UserStory $story,
        AiModelConfig $model,
        string $status = 'completed',
        string $date = '2026-10-10'
    ): RiskAssessment {
        $assessment = RiskAssessment::create([
            'user_story_id' => $story->id,
            'ai_model_config_id' => $model->id,
            'status' => $status,
            'prompt_version' => 1,
        ]);

        // The filters use created_at, not analyzed_at.
        $assessment->timestamps = false;
        $assessment->created_at = $date . ' 12:00:00';
        $assessment->save();
        $assessment->timestamps = true;

        return $assessment;
    }

    private function getFiltered(array $query = [])
    {
        return $this->actingAs($this->viewer)->get(
            route('risk-assessments.index', $query)
        );
    }

    public function test_it_lists_assessments_without_filters(): void
    {
        $this->assessment($this->storyA, $this->modelA);
        $this->assessment($this->storyB, $this->modelB);

        $this->getFiltered()
            ->assertOk()
            ->assertViewHas('assessments', fn ($items) => $items->total() === 2);
    }

    public function test_it_filters_by_user_story_subject(): void
    {
        $matching = $this->assessment($this->storyA, $this->modelA);
        $this->assessment($this->storyB, $this->modelB);

        $this->getFiltered(['search' => 'secure user'])
            ->assertOk()
            ->assertViewHas('assessments', fn ($items) =>
                $items->total() === 1 && $items->first()->id === $matching->id
            );
    }

    public function test_it_filters_by_project(): void
    {
        $matching = $this->assessment($this->storyA, $this->modelA);
        $this->assessment($this->storyB, $this->modelB);

        $this->getFiltered(['project' => $this->projectA->id])
            ->assertOk()
            ->assertViewHas('assessments', fn ($items) =>
                $items->total() === 1 && $items->first()->id === $matching->id
            );
    }

    public function test_it_filters_by_assessment_status(): void
    {
        $this->assessment($this->storyA, $this->modelA, 'completed');
        $matching = $this->assessment($this->storyB, $this->modelB, 'failed');

        $this->getFiltered(['status' => 'failed'])
            ->assertOk()
            ->assertViewHas('assessments', fn ($items) =>
                $items->total() === 1 && $items->first()->id === $matching->id
            );
    }

    public function test_it_filters_by_ai_model(): void
    {
        $matching = $this->assessment($this->storyA, $this->modelA);
        $this->assessment($this->storyB, $this->modelB);

        $this->getFiltered(['ai_model' => $this->modelA->id])
            ->assertOk()
            ->assertViewHas('assessments', fn ($items) =>
                $items->total() === 1 && $items->first()->id === $matching->id
            );
    }

    public function test_it_filters_by_inclusive_creation_date_range(): void
    {
        $this->assessment($this->storyA, $this->modelA, 'completed', '2026-10-01');
        $matching = $this->assessment($this->storyB, $this->modelB, 'completed', '2026-10-10');
        $this->assessment($this->storyA, $this->modelA, 'completed', '2026-10-20');

        $this->getFiltered(['date_from' => '2026-10-10', 'date_to' => '2026-10-10'])
            ->assertOk()
            ->assertViewHas('assessments', fn ($items) =>
                $items->total() === 1 && $items->first()->id === $matching->id
            );
    }

    public function test_it_combines_filters_using_and_logic(): void
    {
        $matching = $this->assessment($this->storyA, $this->modelA, 'completed', '2026-10-10');
        $this->assessment($this->storyA, $this->modelB, 'completed', '2026-10-10');
        $this->assessment($this->storyB, $this->modelA, 'completed', '2026-10-10');
        $this->assessment($this->storyA, $this->modelA, 'failed', '2026-10-10');

        $this->getFiltered([
            'search' => 'Secure',
            'project' => $this->projectA->id,
            'status' => 'completed',
            'ai_model' => $this->modelA->id,
            'date_from' => '2026-10-09',
            'date_to' => '2026-10-11',
        ])
            ->assertOk()
            ->assertViewHas('assessments', fn ($items) =>
                $items->total() === 1 && $items->first()->id === $matching->id
            );
    }

    public function test_it_rejects_invalid_filter_values(): void
    {
        $this->getFiltered(['status' => 'unknown'])
            ->assertSessionHasErrors('status');

        $this->getFiltered(['date_from' => '2026-10-20', 'date_to' => '2026-10-01'])
            ->assertSessionHasErrors('date_to');
    }

    public function test_pagination_keeps_the_selected_filters(): void
    {
        for ($i = 0; $i < 16; $i++) {
            $this->assessment($this->storyA, $this->modelA);
        }
        $this->assessment($this->storyB, $this->modelB);

        $this->getFiltered(['search' => 'Secure', 'status' => 'completed'])
            ->assertOk()
            ->assertViewHas('assessments', function ($items) {
                $pageTwo = $items->url(2);

                return $items->total() === 16
                    && $items->count() === 15
                    && str_contains($pageTwo, 'search=Secure')
                    && str_contains($pageTwo, 'status=completed')
                    && str_contains($pageTwo, 'page=2');
            });
    }
}
