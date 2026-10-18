<?php

namespace Tests\Feature;

use App\DTOs\UserStoryData;
use App\Models\Integration;
use App\Models\Permission;
use App\Models\Project;
use App\Models\RiskAssessment;
use App\Models\RiskDimensionResult;
use App\Models\Role;
use App\Models\User;
use App\Models\UserStory;
use App\Services\UserStorySyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssessmentHistoryTest extends TestCase
{
    use RefreshDatabase;

    private UserStory $story;
    private Integration $integration;
    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->integration = Integration::create([
            'name' => 'Test Taiga',
            'provider' => 'taiga',
        ]);

        Project::create([
            'integration_id' => $this->integration->id,
            'external_id' => '100',
            'name' => 'Risk Assessment Tool',
        ]);

        $this->story = $this->createStory('15', 'Secure User Login');
        $this->user = $this->createAuthorizedUser();
    }

    private function createStory(string $externalId, string $subject): UserStory
    {
        return app(UserStorySyncService::class)->sync(
            $this->integration,
            new UserStoryData(
                externalId: $externalId,
                externalProjectId: '100',
                subject: $subject,
                description: 'Test User Story description.',
                status: 'New',
            )
        );
    }

    private function createAuthorizedUser(): User
    {
        $permission = Permission::create([
            'name' => 'View User Stories',
            'slug' => 'user-stories.view',
            'description' => 'View synchronized stories.',
            'is_system' => true,
        ]);

        $role = Role::create([
            'name' => 'System Analyst',
            'slug' => 'system-analyst',
            'description' => 'Test analyst role.',
        ]);

        $role->permissions()->attach($permission->id);

        return User::factory()->create([
            'role' => $role->slug,
            'status' => 'active',
        ]);
    }

    private function createAssessment(
        UserStory $story,
        string $explanation,
        string $status = 'completed'
    ): RiskAssessment {
        $assessment = RiskAssessment::create([
            'user_story_id' => $story->id,
            'prompt_version' => 1,
            'status' => $status,
            'ai_explanation' => $status === 'completed' ? $explanation : null,
            'analyzed_at' => $status === 'completed' ? now() : null,
        ]);

        if ($status === 'completed') {
            $assessment->findings()->create([
                'type' => 'Requirement Ambiguity',
                'description' => $explanation,
                'technical_details' => 'The requirements need clarification.',
            ]);

            foreach (RiskDimensionResult::DIMENSIONS as $dimension) {
                $assessment->dimensionResults()->create([
                    'dimension' => $dimension,
                    'analysis' => "{$explanation} - {$dimension}",
                ]);
            }
        }

        return $assessment;
    }

    public function test_it_displays_latest_assessment_by_default(): void
    {
        $first = $this->createAssessment(
            $this->story,
            'First assessment explanation.'
        );

        $latest = $this->createAssessment(
            $this->story,
            'Latest assessment explanation.'
        );

        $response = $this->actingAs($this->user)->get(
            route('user-stories.show', $this->story)
        );

        $response->assertOk();

        $response->assertViewHas(
            'latestAssessment',
            fn ($assessment) => $assessment?->id === $latest->id
        );

        $response->assertViewHas(
            'displayAssessment',
            fn ($assessment) => $assessment?->id === $latest->id
        );

        $response->assertViewHas('isHistoricalView', false);

        $this->assertNotEquals($first->id, $latest->id);
    }

    public function test_it_displays_selected_previous_assessment(): void
    {
        $previous = $this->createAssessment(
            $this->story,
            'Previous assessment explanation.'
        );

        $latest = $this->createAssessment(
            $this->story,
            'Latest assessment explanation.'
        );

        $response = $this->actingAs($this->user)->get(
            route('user-stories.show', [
                'userStory' => $this->story,
                'assessment' => $previous->id,
            ])
        );

        $response->assertOk();

        $response->assertViewHas(
            'latestAssessment',
            fn ($assessment) => $assessment?->id === $latest->id
        );

        $response->assertViewHas(
            'displayAssessment',
            fn ($assessment) => $assessment?->id === $previous->id
        );

        $response->assertViewHas('isHistoricalView', true);

        $response->assertSee('Previous assessment explanation.');
    }

    public function test_it_displays_selected_assessment_dimensions(): void
    {
        $previous = $this->createAssessment(
            $this->story,
            'Previous dimension analysis.'
        );

        $this->createAssessment(
            $this->story,
            'Latest dimension analysis.'
        );

        $response = $this->actingAs($this->user)->get(
            route('user-stories.show', [
                'userStory' => $this->story,
                'assessment' => $previous->id,
            ])
        );

        $response->assertOk();

        $response->assertViewHas(
            'dimensionResults',
            function ($results) use ($previous) {
                return $results->count() === 6
                    && $results->every(
                        fn ($result) =>
                            $result->risk_assessment_id === $previous->id
                    );
            }
        );
    }

    public function test_it_preserves_all_previous_assessments(): void
    {
        $first = $this->createAssessment($this->story, 'First analysis.');
        $second = $this->createAssessment($this->story, 'Second analysis.');
        $third = $this->createAssessment($this->story, 'Third analysis.');

        $response = $this->actingAs($this->user)->get(
            route('user-stories.show', $this->story)
        );

        $response->assertOk();

        $response->assertViewHas(
            'assessmentHistory',
            fn ($history) => $history->count() === 3
        );

        foreach ([$first, $second, $third] as $assessment) {
            $this->assertDatabaseHas('risk_assessments', [
                'id' => $assessment->id,
                'user_story_id' => $this->story->id,
            ]);
        }
    }

    public function test_it_rejects_assessment_from_another_story(): void
    {
        $otherStory = $this->createStory('16', 'Another User Story');

        $otherAssessment = $this->createAssessment(
            $otherStory,
            'Other story assessment.'
        );

        $response = $this->actingAs($this->user)->get(
            route('user-stories.show', [
                'userStory' => $this->story,
                'assessment' => $otherAssessment->id,
            ])
        );

        $response->assertNotFound();
    }

    public function test_it_rejects_nonexistent_assessment(): void
    {
        $response = $this->actingAs($this->user)->get(
            route('user-stories.show', [
                'userStory' => $this->story,
                'assessment' => 999999,
            ])
        );

        $response->assertNotFound();
    }

    public function test_it_displays_failed_assessment_status(): void
    {
        $failed = $this->createAssessment(
            $this->story,
            'Failed analysis.',
            'failed'
        );

        $response = $this->actingAs($this->user)->get(
            route('user-stories.show', [
                'userStory' => $this->story,
                'assessment' => $failed->id,
            ])
        );

        $response->assertOk();

        $response->assertViewHas(
            'displayAssessment',
            fn ($assessment) =>
                $assessment?->id === $failed->id
                && $assessment->status === 'failed'
        );

        $response->assertSee('Failed');
    }

    public function test_unauthorized_user_cannot_view_story(): void
    {
        $role = Role::create([
            'name' => 'Restricted User',
            'slug' => 'restricted-user',
            'description' => 'No viewing permission.',
        ]);

        $user = User::factory()->create([
            'role' => $role->slug,
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)->get(
            route('user-stories.show', $this->story)
        );

        $response->assertForbidden();
    }
}
