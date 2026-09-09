<?php

namespace Tests\Unit;

use App\DTOs\UserStoryData;
use App\Models\Integration;
use App\Models\Project;
use App\Services\UserStorySyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class UserStorySyncServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_user_story_and_links_it_to_project(): void
    {
        $integration = Integration::create([
            'name' => 'Test Provider',
            'provider' => 'taiga',
        ]);

        $project = Project::create([
            'integration_id' => $integration->id,
            'external_id' => '100',
            'name' => 'Risk Tool',
        ]);

        $data = new UserStoryData(
            externalId: '15',
            externalProjectId: '100',
            subject: 'Risk Matrix',
            externalRef: '73',
            description: 'Display risks visually',
            status: 'New',
            externalUrl: 'http://example.test/story/15',
        );

        $story = app(UserStorySyncService::class)
            ->sync($integration, $data);

        $this->assertDatabaseHas('user_stories', [
            'id' => $story->id,
            'integration_id' => $integration->id,
            'project_id' => $project->id,
            'external_id' => '15',
            'external_ref' => '73',
            'subject' => 'Risk Matrix',
            'status' => 'New',
        ]);
    }

    public function test_it_updates_existing_story_without_duplicate(): void
    {
        $integration = Integration::create([
            'name' => 'Test Provider',
            'provider' => 'taiga',
        ]);

        Project::create([
            'integration_id' => $integration->id,
            'external_id' => '100',
            'name' => 'Risk Tool',
        ]);

        $service = app(UserStorySyncService::class);

        $service->sync(
            $integration,
            new UserStoryData(
                externalId: '15',
                externalProjectId: '100',
                subject: 'Old Story',
                status: 'New',
            )
        );

        $story = $service->sync(
            $integration,
            new UserStoryData(
                externalId: '15',
                externalProjectId: '100',
                subject: 'Updated Story',
                status: 'Ready',
            )
        );

        $this->assertSame(
            1,
            $integration->userStories()->count()
        );

        $this->assertSame(
            'Updated Story',
            $story->fresh()->subject
        );

        $this->assertSame(
            'Ready',
            $story->fresh()->status
        );
    }

    public function test_same_external_story_id_can_exist_in_different_integrations(): void
    {
        $taiga = Integration::create([
            'name' => 'Taiga',
            'provider' => 'taiga',
        ]);

        $jira = Integration::create([
            'name' => 'Jira',
            'provider' => 'jira',
        ]);

        Project::create([
            'integration_id' => $taiga->id,
            'external_id' => '1',
            'name' => 'Taiga Project',
        ]);

        Project::create([
            'integration_id' => $jira->id,
            'external_id' => '1',
            'name' => 'Jira Project',
        ]);

        $service = app(UserStorySyncService::class);

        $service->sync(
            $taiga,
            new UserStoryData(
                externalId: '10',
                externalProjectId: '1',
                subject: 'Taiga Story',
            )
        );

        $service->sync(
            $jira,
            new UserStoryData(
                externalId: '10',
                externalProjectId: '1',
                subject: 'Jira Story',
            )
        );

        $this->assertDatabaseCount('user_stories', 2);
    }

    public function test_it_rejects_story_when_project_does_not_exist(): void
    {
        $integration = Integration::create([
            'name' => 'Test Provider',
            'provider' => 'taiga',
        ]);

        $this->expectException(RuntimeException::class);

        app(UserStorySyncService::class)->sync(
            $integration,
            new UserStoryData(
                externalId: '15',
                externalProjectId: '999',
                subject: 'Orphan Story',
            )
        );
    }
}
