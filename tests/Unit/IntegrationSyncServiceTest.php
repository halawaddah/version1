<?php

namespace Tests\Unit;

use App\Integrations\Taiga\TaigaApiClient;
use App\Integrations\Taiga\TaigaMapper;
use App\Integrations\Taiga\TaigaProvider;
use App\Models\Integration;
use App\Services\IntegrationSyncService;
use App\Services\ProjectSyncService;
use App\Services\ProviderManager;
use App\Services\UserStorySyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IntegrationSyncServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_synchronizes_projects_and_user_stories(): void
    {
        Http::fake([
            'http://taiga.test/api/v1/projects' => Http::response([
                [
                    'id' => 1,
                    'name' => 'Risk Tool',
                ],
            ]),

            'http://taiga.test/api/v1/userstories' => Http::response([
                [
                    'id' => 10,
                    'ref' => 73,
                    'project' => 1,
                    'subject' => 'Risk Matrix',
                    'status_extra_info' => [
                        'name' => 'New',
                    ],
                ],
            ]),

            'http://taiga.test/api/v1/userstories/10' => Http::response([
                'id' => 10,
                'ref' => 73,
                'project' => 1,
                'subject' => 'Risk Matrix',
                'status_extra_info' => [
                    'name' => 'New',
                ],
            ]),
        ]);

        $integration = Integration::create([
            'name' => 'Test Taiga',
            'provider' => 'taiga',
            'base_url' => 'http://taiga.test',
            'is_active' => true,
        ]);

        $taigaProvider = new TaigaProvider(
            new TaigaApiClient,
            new TaigaMapper
        );

        $service = new IntegrationSyncService(
            new ProviderManager($taigaProvider),
            new ProjectSyncService,
            new UserStorySyncService,
        );

        $result = $service->sync($integration);

        $this->assertSame(1, $result->projectsCount);
        $this->assertSame(1, $result->userStoriesCount);

        $this->assertDatabaseHas('projects', [
            'integration_id' => $integration->id,
            'external_id' => '1',
            'name' => 'Risk Tool',
        ]);

        $this->assertDatabaseHas('user_stories', [
            'integration_id' => $integration->id,
            'external_id' => '10',
            'external_ref' => '73',
            'subject' => 'Risk Matrix',
        ]);

        $this->assertNotNull(
            $integration->fresh()->last_synced_at
        );
    }
}
