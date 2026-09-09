<?php

namespace Tests\Unit;

use App\DTOs\ProjectData;
use App\Models\Integration;
use App\Services\ProjectSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_project(): void
    {
        $integration = Integration::create([
            'name' => 'Test Taiga',
            'provider' => 'taiga',
            'base_url' => 'http://localhost:9000',
        ]);

        $data = new ProjectData(
            externalId: '1',
            name: 'Risk Assessment Tool',
            slug: 'risk-assessment-tool',
            description: 'Graduation project',
            externalUrl: 'http://localhost:9000/project/risk-assessment-tool',
        );

        $project = app(ProjectSyncService::class)
            ->sync($integration, $data);

        $this->assertDatabaseHas('projects', [
            'id' => $project->id,
            'integration_id' => $integration->id,
            'external_id' => '1',
            'name' => 'Risk Assessment Tool',
        ]);
    }

    public function test_it_updates_existing_project_without_creating_duplicate(): void
    {
        $integration = Integration::create([
            'name' => 'Test Provider',
            'provider' => 'taiga',
        ]);

        $service = app(ProjectSyncService::class);

        $service->sync(
            $integration,
            new ProjectData(
                externalId: '1',
                name: 'Old Project Name',
            )
        );

        $project = $service->sync(
            $integration,
            new ProjectData(
                externalId: '1',
                name: 'Updated Project Name',
            )
        );

        $this->assertSame(1, $integration->projects()->count());

        $this->assertSame(
            'Updated Project Name',
            $project->fresh()->name
        );
    }

    public function test_same_external_id_can_exist_in_different_integrations(): void
    {
        $firstIntegration = Integration::create([
            'name' => 'Taiga',
            'provider' => 'taiga',
        ]);

        $secondIntegration = Integration::create([
            'name' => 'Jira',
            'provider' => 'jira',
        ]);

        $service = app(ProjectSyncService::class);

        $service->sync(
            $firstIntegration,
            new ProjectData(
                externalId: '1',
                name: 'Taiga Project',
            )
        );

        $service->sync(
            $secondIntegration,
            new ProjectData(
                externalId: '1',
                name: 'Jira Project',
            )
        );

        $this->assertDatabaseCount('projects', 2);
    }
}
