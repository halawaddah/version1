<?php

namespace Tests\Feature;

use App\DTOs\UserStoryData;
use App\Models\Integration;
use App\Models\Permission;
use App\Models\Project;
use App\Models\RiskAssessment;
use App\Models\Role;
use App\Models\User;
use App\Services\UserStorySyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiskFindingHumanReviewTest extends TestCase
{
    use RefreshDatabase;

    private $story;
    private $assessment;
    private $finding;

    protected function setUp(): void
    {
        parent::setUp();

        $integration = Integration::create(['name' => 'Taiga for review tests', 'provider' => 'taiga']);
        Project::create(['integration_id' => $integration->id, 'external_id' => 'p1', 'name' => 'Review test project']);
        $this->story = app(UserStorySyncService::class)->sync($integration, new UserStoryData(
            externalId: 's1', externalProjectId: 'p1', subject: 'Secure login',
            description: 'The user must authenticate securely.', status: 'New'
        ));
        $this->assessment = RiskAssessment::create(['user_story_id' => $this->story->id, 'status' => 'completed']);
        $this->finding = $this->assessment->findings()->create([
            'type' => 'Security Risk', 'description' => 'Authentication may be weak',
            'probability' => 2, 'impact' => 3, 'risk_score' => 6,
            'severity' => 'Medium', 'scoring_evidence' => 'Authentication not specified.',
        ]);
    }

    private function userWithPermissions(array $slugs): User
    {
        $role = Role::create(['name' => 'Test Reviewer ' . uniqid(), 'slug' => 'test-' . uniqid()]);
        foreach ($slugs as $slug) {
            $permission = Permission::firstOrCreate(['slug' => $slug], ['name' => $slug, 'is_system' => true]);
            $role->permissions()->attach($permission);
        }
        return User::factory()->create(['role' => $role->slug, 'status' => 'active']);
    }

    private function editUrl(): string
    {
        return route('risk-findings.review.update', [$this->story, $this->finding]);
    }

    private function approveUrl(): string
    {
        return route('risk-findings.review.approve', [$this->story, $this->finding]);
    }

    private function validEdit(): array
    {
        return [
            'probability' => 5, 'impact' => 4,
            'scoring_evidence' => 'Story does not specify authentication protections.',
            'reason' => 'Requirements remain insufficient for implementation.',
        ];
    }

    public function test_analyst_can_edit_scores_and_record_before_after_audit(): void
    {
        $analyst = $this->userWithPermissions(['risk-assessments.review']);
        $this->actingAs($analyst)->patch($this->editUrl(), $this->validEdit())->assertRedirect();

        $this->assertDatabaseHas('risk_findings', [
            'id' => $this->finding->id, 'probability' => 5, 'impact' => 4,
            'risk_score' => 20, 'severity' => 'Critical', 'review_status' => 'pending',
        ]);
        $this->assertDatabaseHas('risk_finding_audits', [
            'risk_finding_id' => $this->finding->id, 'user_id' => $analyst->id, 'action' => 'updated',
        ]);
        $audit = $this->finding->audits()->firstOrFail();
        $this->assertSame(2, $audit->old_values['probability']);
        $this->assertSame(20, $audit->new_values['risk_score']);
    }

    public function test_invalid_scores_are_rejected_without_audit(): void
    {
        $analyst = $this->userWithPermissions(['risk-assessments.review']);
        $this->actingAs($analyst)->patch($this->editUrl(), [...$this->validEdit(), 'probability' => 6])
            ->assertSessionHasErrors('probability');
        $this->assertSame(6, $this->finding->fresh()->risk_score);
        $this->assertDatabaseCount('risk_finding_audits', 0);
    }

    public function test_unauthorized_user_cannot_edit_or_approve(): void
    {
        $user = $this->userWithPermissions([]);
        $this->actingAs($user)->patch($this->editUrl(), $this->validEdit())->assertForbidden();
        $this->actingAs($user)->post($this->approveUrl(), ['reason' => 'Reviewed independently.'])->assertForbidden();
    }

    public function test_separate_authorized_user_can_approve(): void
    {
        $analyst = $this->userWithPermissions(['risk-assessments.review']);
        $approver = $this->userWithPermissions(['risk-assessments.approve']);
        $this->actingAs($analyst)->patch($this->editUrl(), $this->validEdit())->assertRedirect();
        $this->actingAs($approver)->post($this->approveUrl(), ['reason' => 'Evidence and scoring verified.'])
            ->assertRedirect();
        $this->assertDatabaseHas('risk_findings', [
            'id' => $this->finding->id, 'review_status' => 'approved', 'reviewed_by' => $approver->id,
        ]);
        $this->assertDatabaseHas('risk_finding_audits', [
            'risk_finding_id' => $this->finding->id, 'action' => 'approved', 'user_id' => $approver->id,
        ]);
    }

    public function test_editor_cannot_approve_any_finding_in_same_assessment(): void
    {
        $actor = $this->userWithPermissions(['risk-assessments.review', 'risk-assessments.approve']);
        $this->actingAs($actor)->patch($this->editUrl(), $this->validEdit())->assertRedirect();
        $this->actingAs($actor)->post($this->approveUrl(), ['reason' => 'Self approval attempt denied.'])
            ->assertSessionHasErrors('review');
        $this->assertSame('pending', $this->finding->fresh()->review_status);
    }

    public function test_unscored_finding_cannot_be_approved(): void
    {
        $this->finding->update(['probability' => null, 'impact' => null, 'risk_score' => null, 'severity' => null]);
        $approver = $this->userWithPermissions(['risk-assessments.approve']);
        $this->actingAs($approver)->post($this->approveUrl(), ['reason' => 'Reviewed independently.'])
            ->assertSessionHasErrors('review');
    }

    public function test_edit_after_approval_resets_approval_with_audit(): void
    {
        $approver = $this->userWithPermissions(['risk-assessments.approve']);
        $editor = $this->userWithPermissions(['risk-assessments.review']);
        $this->actingAs($approver)->post($this->approveUrl(), ['reason' => 'Initial verification is complete.']);
        $this->actingAs($editor)->patch($this->editUrl(), $this->validEdit())->assertRedirect();
        $finding = $this->finding->fresh();
        $this->assertSame('pending', $finding->review_status);
        $this->assertNull($finding->reviewed_by);
        $this->assertNull($finding->reviewed_at);
        $this->assertSame(2, $finding->audits()->count());
    }

    public function test_foreign_story_cannot_edit_finding(): void
    {
        $analyst = $this->userWithPermissions(['risk-assessments.review']);
        $this->actingAs($analyst)->patch(
            '/user-stories/999999/risk-findings/' . $this->finding->id . '/review', $this->validEdit()
        )->assertNotFound();
    }
}
