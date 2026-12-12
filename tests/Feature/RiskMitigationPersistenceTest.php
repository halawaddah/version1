<?php

namespace Tests\Feature;

use App\DTOs\UserStoryData;
use App\Models\Integration;
use App\Models\Project;
use App\Models\RiskAssessment;
use App\Models\RiskFinding;
use App\Models\RiskMitigation;
use App\Services\UserStorySyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiskMitigationPersistenceTest extends TestCase
{
    use RefreshDatabase;

    private function finding(): RiskFinding
    {
        $integration = Integration::create(['name' => 'Mitigation test', 'provider' => 'taiga']);
        Project::create(['integration_id' => $integration->id, 'external_id' => 'p1', 'name' => 'Test project']);
        $story = app(UserStorySyncService::class)->sync($integration, new UserStoryData(
            externalId: 's1', externalProjectId: 'p1', subject: 'Secure login',
            description: 'Users must log in securely.', status: 'New'
        ));
        $assessment = RiskAssessment::create([
            'user_story_id' => $story->id,
            'status' => 'completed',
        ]);

        return $assessment->findings()->create([
            'type' => 'Security Risk',
            'description' => 'The login requirement does not define session protections.',
        ]);
    }

    public function test_recommendation_is_linked_to_finding_and_starts_as_draft(): void
    {
        $finding = $this->finding();
        $mitigation = $finding->mitigations()->create([
            'recommendation' => 'Define measurable session protection acceptance criteria.',
            'rationale' => 'Session protection is underspecified.',
        ]);

        $this->assertSame($finding->id, $mitigation->riskFinding->id);
        $this->assertSame('draft', $mitigation->fresh()->status);
        $this->assertSame('ai', $mitigation->fresh()->source);
        $this->assertCount(1, $finding->fresh()->mitigations);
    }

    public function test_multiple_recommendations_can_be_saved_without_overwriting(): void
    {
        $finding = $this->finding();
        $finding->mitigations()->create(['recommendation' => 'Define the expected behavior.']);
        $finding->mitigations()->create(['recommendation' => 'Add acceptance criteria for negative cases.']);

        $this->assertCount(2, $finding->fresh()->mitigations);
    }

    public function test_deleting_finding_cascades_to_its_recommendations(): void
    {
        $finding = $this->finding();
        $finding->mitigations()->create(['recommendation' => 'Specify security acceptance criteria.']);
        $finding->delete();

        $this->assertDatabaseCount('risk_mitigations', 0);
    }

    public function test_status_cannot_be_mass_assigned_as_approved(): void
    {
        $finding = $this->finding();
        $mitigation = $finding->mitigations()->create([
            'recommendation' => 'Define the session policy.',
            'status' => 'approved',
        ]);

        $this->assertSame('draft', $mitigation->fresh()->status);
    }
}
