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

class RiskMitigationReviewTest extends TestCase
{
    use RefreshDatabase;

    private $story;
    private $finding;
    private $mitigation;

    protected function setUp(): void
    {
        parent::setUp();
        $integration = Integration::create(['name' => 'Mitigation review test', 'provider' => 'taiga']);
        Project::create(['integration_id' => $integration->id, 'external_id' => 'p1', 'name' => 'Project']);
        $this->story = app(UserStorySyncService::class)->sync($integration, new UserStoryData(
            externalId: 'us1', externalProjectId: 'p1', subject: 'Secure login',
            description: 'Security requirements are missing.', status: 'New'
        ));
        $assessment = RiskAssessment::create(['user_story_id' => $this->story->id, 'status' => 'completed']);
        $this->finding = $assessment->findings()->create([
            'type' => 'Requirements', 'description' => 'Missing security acceptance criteria.',
        ]);
        $this->mitigation = $this->finding->mitigations()->create([
            'recommendation' => 'Define clear acceptance criteria for secure login.',
            'rationale' => 'Missing criteria may cause implementation gaps.',
        ]);
    }

    private function actor(array $slugs): User
    {
        $role = Role::create(['name' => 'Mitigation review '.uniqid(), 'slug' => 'review-'.uniqid()]);
        foreach ($slugs as $slug) {
            $permission = Permission::firstOrCreate(['slug' => $slug], ['name' => $slug, 'is_system' => true]);
            $role->permissions()->attach($permission);
        }
        return User::factory()->create(['role' => $role->slug, 'status' => 'active']);
    }

    private function editUrl(): string
    {
        return route('risk-mitigations.review.update', [$this->story, $this->finding, $this->mitigation]);
    }

    private function approveUrl(): string
    {
        return route('risk-mitigations.review.approve', [$this->story, $this->finding, $this->mitigation]);
    }

    private function edit(): array
    {
        return [
            'recommendation' => 'Document secure login behavior and the complete acceptance criteria.',
            'rationale' => 'The product owner needs to confirm all expected login outcomes.',
            'reason' => 'Clarify incomplete mitigation steps before approval.',
        ];
    }

    public function test_authorized_editor_revises_draft_and_creates_audit(): void
    {
        $editor = $this->actor(['mitigations.manage']);
        $this->actingAs($editor)->patch($this->editUrl(), $this->edit())->assertRedirect();
        $this->assertDatabaseHas('risk_mitigations', [
            'id' => $this->mitigation->id,
            'status' => 'pending',
            'recommendation' => $this->edit()['recommendation'],
        ]);
        $this->assertDatabaseHas('risk_mitigation_audits', [
            'risk_mitigation_id' => $this->mitigation->id, 'user_id' => $editor->id, 'action' => 'updated',
        ]);
    }

    public function test_independent_user_approves_only_after_revision(): void
    {
        $this->actingAs($this->actor(['mitigations.manage']))->patch($this->editUrl(), $this->edit())->assertRedirect();
        $approver = $this->actor(['mitigations.approve']);
        $this->actingAs($approver)->post($this->approveUrl(), ['reason' => 'Reviewed and accepted the mitigation proposal.'])->assertRedirect();
        $this->assertDatabaseHas('risk_mitigations', [
            'id' => $this->mitigation->id, 'status' => 'approved', 'reviewed_by' => $approver->id,
        ]);
        $this->assertDatabaseHas('risk_mitigation_audits', [
            'risk_mitigation_id' => $this->mitigation->id, 'user_id' => $approver->id, 'action' => 'approved',
        ]);
    }

    public function test_draft_cannot_be_approved_without_human_revision(): void
    {
        $this->actingAs($this->actor(['mitigations.approve']))->post($this->approveUrl(), [
            'reason' => 'Attempt to approve unchanged AI recommendation.',
        ])->assertSessionHasErrors('review');
        $this->assertDatabaseHas('risk_mitigations', ['id' => $this->mitigation->id, 'status' => 'draft']);
        $this->assertDatabaseCount('risk_mitigation_audits', 0);
    }

    public function test_editor_cannot_approve_their_own_recommendation(): void
    {
        $editor = $this->actor(['mitigations.manage', 'mitigations.approve']);
        $this->actingAs($editor)->patch($this->editUrl(), $this->edit())->assertRedirect();
        $this->actingAs($editor)->post($this->approveUrl(), [
            'reason' => 'Attempt to approve my own recommendation edit.',
        ])->assertSessionHasErrors('review');
        $this->assertDatabaseHas('risk_mitigations', ['id' => $this->mitigation->id, 'status' => 'pending']);
    }

    public function test_unauthorized_user_cannot_edit_or_approve(): void
    {
        $user = $this->actor(['user-stories.view']);
        $this->actingAs($user)->patch($this->editUrl(), $this->edit())->assertForbidden();
        $this->actingAs($user)->post($this->approveUrl(), [
            'reason' => 'Approval should fail without permission.',
        ])->assertForbidden();
        $this->assertDatabaseCount('risk_mitigation_audits', 0);
    }

    public function test_other_finding_mitigation_is_not_accessible(): void
    {
        $other = $this->finding->riskAssessment->findings()->create([
            'type' => 'Other', 'description' => 'Different risk.',
        ]);
        $url = route('risk-mitigations.review.update', [$this->story, $other, $this->mitigation]);
        $this->actingAs($this->actor(['mitigations.manage']))->patch($url, $this->edit())->assertNotFound();
    }

    public function test_no_op_revision_is_rejected(): void
    {
        $data = $this->edit();
        $data['recommendation'] = $this->mitigation->recommendation;
        $data['rationale'] = $this->mitigation->rationale;
        $this->actingAs($this->actor(['mitigations.manage']))->patch($this->editUrl(), $data)
            ->assertSessionHasErrors('recommendation');
        $this->assertDatabaseCount('risk_mitigation_audits', 0);
    }

    public function test_edit_after_approval_revokes_approval(): void
    {
        $editor = $this->actor(['mitigations.manage']);
        $this->actingAs($editor)->patch($this->editUrl(), $this->edit())->assertRedirect();
        $this->actingAs($this->actor(['mitigations.approve']))->post($this->approveUrl(), [
            'reason' => 'The mitigation has passed independent review.',
        ])->assertRedirect();
        $revised = $this->edit();
        $revised['recommendation'] = 'Add a verified acceptance test checklist for authentication failures.';
        $this->actingAs($editor)->patch($this->editUrl(), $revised)->assertRedirect();
        $this->assertDatabaseHas('risk_mitigations', [
            'id' => $this->mitigation->id, 'status' => 'pending', 'reviewed_by' => null,
        ]);
        $this->assertDatabaseCount('risk_mitigation_audits', 3);
    }
}
