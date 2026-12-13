<?php

namespace Tests\Feature;

use App\Models\Integration;
use App\Models\Permission;
use App\Models\Project;
use App\Models\RiskAssessment;
use App\Models\Role;
use App\Models\User;
use App\Models\UserStory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiskDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function actor(bool $allowed): User
    {
        $role = Role::create(['name' => 'Risk dashboard '.uniqid(), 'slug' => 'risk-dashboard-'.uniqid()]);
        if ($allowed) {
            $permission = Permission::firstOrCreate(['slug' => 'dashboard.risks.view'], [
                'name' => 'View risk dashboard', 'is_system' => true,
            ]);
            $role->permissions()->attach($permission);
        }

        return User::factory()->create(['role' => $role->slug, 'status' => 'active']);
    }

    private function story(string $externalId, string $projectId): UserStory
    {
        $integration = Integration::firstOrCreate(['name' => 'Dashboard Taiga'], ['provider' => 'taiga']);
        $project = Project::firstOrCreate(
            ['integration_id' => $integration->id, 'external_id' => $projectId],
            ['name' => 'Project '.$projectId]
        );
        return UserStory::create([
            'integration_id' => $integration->id,
            'project_id' => $project->id,
            'external_id' => $externalId,
            'subject' => 'Story '.$externalId,
            'status' => 'New',
        ]);
    }

    private function finding(UserStory $story, ?int $p, ?int $i, string $review = 'pending', string $status = 'completed'): void
    {
        $assessment = RiskAssessment::create(['user_story_id' => $story->id, 'status' => $status]);
        $assessment->findings()->create([
            'type' => 'Requirement Gap',
            'description' => 'Acceptance criteria are unclear.',
            'probability' => $p,
            'impact' => $i,
            'risk_score' => $p !== null && $i !== null ? $p * $i : null,
            'review_status' => $review,
        ]);
    }

    public function test_guest_is_redirected_and_non_permitted_user_is_forbidden(): void
    {
        $this->get(route('risk-dashboard.index'))->assertRedirect(route('login'));
        $this->actingAs($this->actor(false))->get(route('risk-dashboard.index'))->assertForbidden();
    }

    public function test_empty_dashboard_is_rendered(): void
    {
        $this->actingAs($this->actor(true))
            ->get(route('risk-dashboard.index'))
            ->assertOk()
            ->assertSee('Risk Dashboard &amp; Matrix', false)
            ->assertSee('No matching risk findings.');
    }

    public function test_latest_completed_assessment_only_is_counted(): void
    {
        $story = $this->story('A', 'P1');
        $this->finding($story, 5, 5);
        $this->finding($story, 2, 2, 'approved');

        $this->actingAs($this->actor(true))
            ->get(route('risk-dashboard.index'))
            ->assertOk()
            ->assertViewHas('totalFindings', 1)
            ->assertViewHas('severityCounts', fn ($counts) => $counts['Low'] === 1 && $counts['Critical'] === 0)
            ->assertViewHas('reviewCounts', fn ($counts) => $counts['approved'] === 1);
    }

    public function test_failed_assessment_is_not_counted(): void
    {
        $story = $this->story('B', 'P2');
        $this->finding($story, 4, 4, 'pending', 'completed');
        $this->finding($story, 5, 5, 'pending', 'failed');

        $this->actingAs($this->actor(true))
            ->get(route('risk-dashboard.index'))
            ->assertViewHas('totalFindings', 1)
            ->assertViewHas('severityCounts', fn ($counts) => $counts['High'] === 1 && $counts['Critical'] === 0);
    }

    public function test_unscored_findings_are_not_put_into_low_matrix_cell(): void
    {
        $story = $this->story('C', 'P3');
        $this->finding($story, null, null);

        $this->actingAs($this->actor(true))
            ->get(route('risk-dashboard.index'))
            ->assertViewHas('severityCounts', fn ($counts) => $counts['Unscored'] === 1 && $counts['Low'] === 0)
            ->assertViewHas('matrix', fn ($matrix) => array_sum(array_map('array_sum', $matrix)) === 0);
    }

    public function test_project_severity_and_review_filters_are_applied(): void
    {
        $first = $this->story('D', 'P4');
        $second = $this->story('E', 'P5');
        $this->finding($first, 3, 3, 'approved');
        $this->finding($second, 5, 5, 'pending');

        $this->actingAs($this->actor(true))
            ->get(route('risk-dashboard.index', [
                'project' => $first->project_id,
                'severity' => 'Medium',
                'review_status' => 'approved',
            ]))
            ->assertOk()
            ->assertViewHas('totalFindings', 1)
            ->assertSee('Story D')
            ->assertDontSee('Story E');
    }

    public function test_invalid_filters_are_rejected(): void
    {
        $this->actingAs($this->actor(true))
            ->get(route('risk-dashboard.index', ['severity' => 'unknown']))
            ->assertSessionHasErrors('severity');
    }
    public function test_matrix_cell_shows_matching_risks_and_story_links_only(): void
    {
        $matching = $this->story('DRILL-MATCH', 'P1');
        $other = $this->story('DRILL-OTHER', 'P2');
        $this->finding($matching, 3, 4, 'approved');
        $this->finding($other, 1, 1);

        $this->actingAs($this->actor(true))
            ->get(route('risk-dashboard.index', ['matrix_probability' => 3, 'matrix_impact' => 4]))
            ->assertOk()
            ->assertViewHas('selectedCellFindings', fn ($rows) => $rows->count() === 1
                && $rows->first()['story']->id === $matching->id
                && $rows->first()['score'] === 12)
            ->assertSee('Matrix Risk Details')
            ->assertSee('Story DRILL-MATCH')
            ->assertSee(route('user-stories.show', $matching), false);
    }

    public function test_matrix_cell_respects_dashboard_filters(): void
    {
        $first = $this->story('DRILL-A', 'P1');
        $second = $this->story('DRILL-B', 'P2');
        $this->finding($first, 2, 3, 'approved');
        $this->finding($second, 2, 3, 'pending');

        $this->actingAs($this->actor(true))
            ->get(route('risk-dashboard.index', [
                'project' => $first->project_id,
                'matrix_probability' => 2,
                'matrix_impact' => 3,
            ]))
            ->assertOk()
            ->assertViewHas('selectedCellFindings', fn ($rows) => $rows->count() === 1
                && $rows->first()['story']->id === $first->id);
    }

    public function test_matrix_drilldown_rejects_invalid_or_partial_coordinates(): void
    {
        $actor = $this->actor(true);
        $this->actingAs($actor)
            ->get(route('risk-dashboard.index', ['matrix_probability' => 6, 'matrix_impact' => 1]))
            ->assertSessionHasErrors('matrix_probability');
        $this->actingAs($actor)
            ->get(route('risk-dashboard.index', ['matrix_probability' => 2]))
            ->assertSessionHasErrors('matrix_impact');
        $this->actingAs($actor)
            ->get(route('risk-dashboard.index', ['matrix_impact' => 2]))
            ->assertSessionHasErrors('matrix_probability');
    }

    public function test_matrix_drilldown_still_requires_dashboard_permission(): void
    {
        $this->actingAs($this->actor(false))
            ->get(route('risk-dashboard.index', ['matrix_probability' => 2, 'matrix_impact' => 2]))
            ->assertForbidden();
    }


    public function test_story_priority_uses_max_valid_risk_in_latest_completed_assessment(): void
    {
        $story = $this->story('PRIORITY', 'P1');
        $this->finding($story, 5, 5); // historical Critical: must not count
        $assessment = RiskAssessment::create(['user_story_id' => $story->id, 'status' => 'completed']);
        $assessment->findings()->create(['type' => 'Gap', 'description' => 'Low risk', 'probability' => 1, 'impact' => 2, 'risk_score' => 2]);
        $assessment->findings()->create(['type' => 'Gap', 'description' => 'High risk', 'probability' => 4, 'impact' => 3, 'risk_score' => 12]);

        $this->actingAs($this->actor(true))->get(route('risk-dashboard.index'))
            ->assertOk()
            ->assertViewHas('storyPriorities', fn ($items) => $items->count() === 1
                && $items->first()['score'] === 12
                && $items->first()['priority'] === 'High'
                && $items->first()['scored_findings'] === 2)
            ->assertSee('User Story Risk Priority');
    }

    public function test_story_priority_stays_unscored_without_valid_ratings(): void
    {
        $story = $this->story('NO-SCORE', 'P1');
        $this->finding($story, null, null);
        $this->actingAs($this->actor(true))->get(route('risk-dashboard.index'))
            ->assertViewHas('storyPriorities', fn ($items) => $items->first()['score'] === null
                && $items->first()['priority'] === 'Unscored'
                && $items->first()['unscored_findings'] === 1);
    }

    public function test_story_priority_does_not_change_with_severity_or_review_filters(): void
    {
        $story = $this->story('FILTER-PRIORITY', 'P1');
        $assessment = RiskAssessment::create(['user_story_id' => $story->id, 'status' => 'completed']);
        $assessment->findings()->create(['type' => 'Gap', 'description' => 'Critical risk', 'probability' => 5, 'impact' => 5, 'risk_score' => 25, 'review_status' => 'pending']);
        $assessment->findings()->create(['type' => 'Gap', 'description' => 'Low risk', 'probability' => 1, 'impact' => 1, 'risk_score' => 1, 'review_status' => 'approved']);

        $this->actingAs($this->actor(true))->get(route('risk-dashboard.index', ['severity' => 'Low', 'review_status' => 'approved']))
            ->assertViewHas('totalFindings', 1)
            ->assertViewHas('storyPriorities', fn ($items) => $items->first()['score'] === 25
                && $items->first()['priority'] === 'Critical');
    }

    public function test_story_priority_is_scoped_to_selected_project(): void
    {
        $first = $this->story('FIRST-PRIORITY', 'P1');
        $second = $this->story('SECOND-PRIORITY', 'P2');
        $this->finding($first, 2, 2);
        $this->finding($second, 5, 5);
        $this->actingAs($this->actor(true))->get(route('risk-dashboard.index', ['project' => $first->project_id]))
            ->assertViewHas('storyPriorities', fn ($items) => $items->count() === 1
                && $items->first()['story']->id === $first->id
                && $items->first()['priority'] === 'Low');
    }

    public function test_story_priority_is_visible_in_selected_matrix_cell(): void
    {
        $story = $this->story('CELL-PRIORITY', 'P1');
        $assessment = RiskAssessment::create(['user_story_id' => $story->id, 'status' => 'completed']);
        $assessment->findings()->create(['type' => 'Gap', 'description' => 'Matrix cell risk', 'probability' => 2, 'impact' => 2, 'risk_score' => 4]);
        $assessment->findings()->create(['type' => 'Gap', 'description' => 'Critical story risk', 'probability' => 5, 'impact' => 5, 'risk_score' => 25]);
        $this->actingAs($this->actor(true))->get(route('risk-dashboard.index', ['matrix_probability' => 2, 'matrix_impact' => 2]))
            ->assertOk()
            ->assertViewHas('selectedCellFindings', fn ($items) => $items->count() === 1
                && $items->first()['story_priority']['priority'] === 'Critical')
            ->assertSee('Story Priority');
    }

}
