<?php

namespace Tests\Unit;

use App\Integrations\Taiga\TaigaApiClient;
use App\Integrations\Taiga\TaigaMapper;
use App\Integrations\Taiga\TaigaProvider;
use App\Models\Integration;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TaigaProviderTest extends TestCase
{
    public function test_it_has_taiga_provider_name(): void
    {
        $provider = new TaigaProvider(
            new TaigaApiClient,
            new TaigaMapper
        );

        $this->assertSame('taiga', $provider->name());
    }

    public function test_it_returns_mapped_projects(): void
    {
        Http::fake([
            'http://taiga.test/api/v1/projects' => Http::response([
                [
                    'id' => 10,
                    'name' => 'Test Project',
                    'slug' => 'test-project',
                ],
            ]),
        ]);

        $integration = new Integration([
            'name' => 'Test Taiga',
            'provider' => 'taiga',
            'base_url' => 'http://taiga.test',
        ]);

        $provider = new TaigaProvider(
            new TaigaApiClient,
            new TaigaMapper
        );

        $projects = $provider->projects($integration);

        $this->assertCount(1, $projects);
        $this->assertSame('10', $projects[0]->externalId);
        $this->assertSame('Test Project', $projects[0]->name);
    }

    public function test_it_returns_mapped_user_stories(): void
    {
        Http::fake([
            'http://taiga.test/api/v1/userstories' => Http::response([
                [
                    'id' => 15,
                    'ref' => 73,
                    'project' => 10,
                    'subject' => 'Risk Matrix',
                    'status_extra_info' => [
                        'name' => 'New',
                    ],
                ],
            ]),

            'http://taiga.test/api/v1/userstories/15' => Http::response([
                'id' => 15,
                'ref' => 73,
                'project' => 10,
                'subject' => 'Risk Matrix',
                'status_extra_info' => [
                    'name' => 'New',
                ],
            ]),
        ]);

        $integration = new Integration([
            'name' => 'Test Taiga',
            'provider' => 'taiga',
            'base_url' => 'http://taiga.test',
        ]);

        $provider = new TaigaProvider(
            new TaigaApiClient,
            new TaigaMapper
        );

        $stories = $provider->userStories($integration);

        $this->assertCount(1, $stories);
        $this->assertSame('15', $stories[0]->externalId);
        $this->assertSame('10', $stories[0]->externalProjectId);
        $this->assertSame('73', $stories[0]->externalRef);
        $this->assertSame('Risk Matrix', $stories[0]->subject);
        $this->assertSame('New', $stories[0]->status);
    }
}
