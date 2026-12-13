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

class RiskMitigationExecutionTest extends TestCase
{
    use RefreshDatabase;

    private $story;
    private $finding;
    private $mitigation;

    protected function setUp(): void
    {
        parent::setUp();
        $integration = Integration::create(['name' => 'Execution test', 'provider' => 'taiga']);
        Project::create(['integration_id' => $integration->id, 'external_id' => 'p1', 'name' => 'Project']);
        $this->story = app(UserStorySyncService::class)->sync($integration, new UserStoryData(
            externalId: 'us1', externalProjectId: 'p1', subject: 'Secure login',
            description: 'Security acceptance criteria are missing.', status: 'New'
        ));
        $assessment = RiskAssessment::create(['user_story_id' => $this->story->id, 'status' => 'completed']);
        $this->finding = $assessment->findings()->create([
            'type' => 'Requirements', 'description' => 'Missing security acceptance criteria.',
        ]);
        $this->mitigation = $this->finding->mitigations()->create([
            'recommendation' => 'Define comprehensive secure login acceptance criteria.',
            'rationale' => 'Requirements are incomplete.',
        ]);
    }

    private function actor(bool $permitted = true): User
    {
        $role = Role::create(['name' => 'Execution '.uniqid(), 'slug' => 'execution-'.uniqid()]);
        if ($permitted) {
            $permission = Permission::firstOrCreate(['slug' => 'mitigations.execute'],
                ['name' => 'Track mitigation execution', 'is_system' => true]);
            $role->permissions()->attach($permission);
        }
        return User::factory()->create(['role' => $role->slug, 'status' => 'active']);
    }

    private function url(): string
    {
        return route('risk-mitigations.execution.activate', [$this->story, $this->finding, $this->mitigation]);
    }

    private function patchUrl(): string
    {
        return route('risk-mitigations.execution.update', [$this->story, $this->finding, $this->mitigation]);
    }

    private function approve(): void
    {
        $this->mitigation->forceFill(['status' => 'approved'])->save();
    }

    public function test_draft_cannot_be_tracked(): void
    {
        $this->actingAs($this->actor())->post($this->url(), ['reason' => 'Begin this approved mitigation.'])
            ->assertSessionHasErrors('execution');
        $this->assertDatabaseCount('risk_mitigation_executions', 0);
    }

    public function test_approved_mitigation_activates_with_audit(): void
    {
        $this->approve();
        $this->actingAs($this->actor())->post($this->url(), ['reason' => 'Ready to track mitigation work.'])
            ->assertRedirect();
        $this->assertDatabaseHas('risk_mitigation_executions', [
            'risk_mitigation_id' => $this->mitigation->id, 'status' => 'not_started',
        ]);
        $this->assertDatabaseHas('risk_mitigation_execution_audits', [
            'old_status' => null, 'new_status' => 'not_started',
        ]);
    }

    public function test_updates_preserve_history_and_completion_time(): void
    {
        $this->approve();
        $this->actingAs($this->actor())->post($this->url(), ['reason' => 'Start tracking this mitigation.']);
        $this->patch($this->patchUrl(), ['status' => 'in_progress', 'reason' => 'Work has been assigned and started.'])
            ->assertRedirect();
        $this->patch($this->patchUrl(), ['status' => 'completed', 'reason' => 'Implementation finished successfully.'])
            ->assertRedirect();
        $this->assertDatabaseHas('risk_mitigation_executions', [
            'risk_mitigation_id' => $this->mitigation->id, 'status' => 'completed',
        ]);
        $this->assertNotNull($this->mitigation->execution()->first()->completed_at);
        $this->assertDatabaseCount('risk_mitigation_execution_audits', 3);
    }

    public function test_permission_and_relationship_are_enforced(): void
    {
        $this->approve();
        $this->actingAs($this->actor(false))->post($this->url(), ['reason' => 'Unauthorized execution start.'])
            ->assertForbidden();
        $other = $this->finding->riskAssessment->findings()->create([
            'type' => 'Other', 'description' => 'An unrelated risk finding.',
        ]);
        $wrongUrl = route('risk-mitigations.execution.activate', [$this->story, $other, $this->mitigation]);
        $this->actingAs($this->actor())->post($wrongUrl, ['reason' => 'Wrong finding relationship.'])
            ->assertNotFound();
        $this->assertDatabaseCount('risk_mitigation_executions', 0);
    }

    public function test_duplicate_activation_and_no_change_are_rejected(): void
    {
        $this->approve();
        $this->actingAs($this->actor())->post($this->url(), ['reason' => 'Tracking the approved recommendation.'])
            ->assertRedirect();
        $this->post($this->url(), ['reason' => 'Repeat activation must be rejected.'])
            ->assertSessionHasErrors('execution');
        $this->patch($this->patchUrl(), ['status' => 'not_started', 'reason' => 'No actual progress has occurred.'])
            ->assertSessionHasErrors('status');
        $this->assertDatabaseCount('risk_mitigation_execution_audits', 1);
    }

    public function test_revised_recommendation_blocks_progress_without_losing_history(): void
    {
        $this->approve();
        $this->actingAs($this->actor())->post($this->url(), ['reason' => 'Start approved mitigation tracking.']);
        $this->mitigation->forceFill(['status' => 'pending'])->save();
        $this->patch($this->patchUrl(), ['status' => 'in_progress', 'reason' => 'Cannot continue without approval.'])
            ->assertSessionHasErrors('execution');
        $this->assertDatabaseHas('risk_mitigation_executions', [
            'risk_mitigation_id' => $this->mitigation->id, 'status' => 'not_started',
        ]);
        $this->assertDatabaseCount('risk_mitigation_execution_audits', 1);
    }
}
