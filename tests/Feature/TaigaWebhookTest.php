<?php

namespace Tests\Feature;

use App\Models\Integration;
use App\Models\Project;
use App\Models\UserStory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaigaWebhookTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'test-taiga-webhook-secret';

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('services.taiga.webhook_secret', self::SECRET);
    }

    private function signedPost(array $payload, ?string $secret = null)
    {
        $signature = hash_hmac(
            'sha1',
            json_encode($payload),
            $secret ?? self::SECRET
        );

        return $this->withHeader(
            'X-TAIGA-WEBHOOK-SIGNATURE',
            $signature
        )->postJson('/api/webhooks/taiga', $payload);
    }

    public function test_rejects_missing_signature(): void
    {
        $response = $this->postJson('/api/webhooks/taiga', [
            'type' => 'userstory',
        ]);

        $response->assertStatus(401);
    }

    public function test_rejects_invalid_signature(): void
    {
        $response = $this->withHeader(
            'X-TAIGA-WEBHOOK-SIGNATURE',
            'invalid-signature'
        )->postJson('/api/webhooks/taiga', [
            'type' => 'userstory',
        ]);

        $response->assertStatus(401);
    }

    public function test_rejects_modified_payload(): void
    {
        $original = [
            'type' => 'userstory',
            'action' => 'create',
        ];

        $signature = hash_hmac(
            'sha1',
            json_encode($original),
            self::SECRET
        );

        $modified = [
            'type' => 'userstory',
            'action' => 'delete',
        ];

        $this->withHeader(
            'X-TAIGA-WEBHOOK-SIGNATURE',
            $signature
        )->postJson('/api/webhooks/taiga', $modified)
            ->assertStatus(401);
    }

    public function test_rejects_request_without_configured_secret(): void
    {
        config()->set('services.taiga.webhook_secret', null);

        $this->signedPost([
            'type' => 'userstory',
        ])->assertStatus(401);
    }

    public function test_ignores_unrelated_event_with_valid_signature(): void
    {
        $this->signedPost([
            'type' => 'project',
            'action' => 'change',
        ])->assertOk()
          ->assertJson([
              'message' => 'Event ignored.',
          ]);
    }

    public function test_returns_503_without_active_integration(): void
    {
        $this->signedPost([
            'type' => 'userstory',
            'action' => 'create',
            'data' => ['id' => 10],
        ])->assertStatus(503);
    }

    public function test_rejects_invalid_payload(): void
    {
        Integration::create([
            'name' => 'Test Taiga',
            'provider' => 'taiga',
            'base_url' => 'http://taiga.test',
            'is_active' => true,
        ]);

        $this->signedPost([
            'type' => 'userstory',
            'action' => 'create',
            'data' => ['subject' => 'Missing ID'],
        ])->assertStatus(422);
    }

    public function test_webhook_creates_user_story(): void
    {
        $integration = Integration::create([
            'name' => 'Test Taiga',
            'provider' => 'taiga',
            'base_url' => 'http://taiga.test',
            'is_active' => true,
        ]);

        $project = Project::create([
            'integration_id' => $integration->id,
            'external_id' => '100',
            'name' => 'Risk Tool',
        ]);

        $this->signedPost([
            'type' => 'userstory',
            'action' => 'create',
            'data' => [
                'id' => 15,
                'project' => 100,
                'ref' => 73,
                'subject' => 'Risk Matrix',
                'description' => 'Display risks visually',
                'status_extra_info' => [
                    'name' => 'New',
                ],
            ],
        ])->assertOk()
          ->assertJson([
              'message' => 'User Story synchronized successfully.',
          ]);

        $this->assertDatabaseHas('user_stories', [
            'integration_id' => $integration->id,
            'project_id' => $project->id,
            'external_id' => '15',
            'external_ref' => '73',
            'subject' => 'Risk Matrix',
            'status' => 'New',
            'deleted_at' => null,
        ]);
    }

    public function test_webhook_updates_story_without_duplicate(): void
    {
        $integration = Integration::create([
            'name' => 'Test Taiga',
            'provider' => 'taiga',
            'base_url' => 'http://taiga.test',
            'is_active' => true,
        ]);

        Project::create([
            'integration_id' => $integration->id,
            'external_id' => '100',
            'name' => 'Risk Tool',
        ]);

        $this->signedPost([
            'type' => 'userstory',
            'action' => 'create',
            'data' => [
                'id' => 15,
                'project' => 100,
                'subject' => 'Original Story',
            ],
        ])->assertOk();

        $originalId = UserStory::query()
            ->where('integration_id', $integration->id)
            ->where('external_id', '15')
            ->firstOrFail()
            ->id;

        $this->signedPost([
            'type' => 'userstory',
            'action' => 'change',
            'data' => [
                'id' => 15,
                'project' => 100,
                'subject' => 'Updated Story',
                'status_extra_info' => [
                    'name' => 'Ready',
                ],
            ],
        ])->assertOk();

        $this->assertDatabaseHas('user_stories', [
            'id' => $originalId,
            'integration_id' => $integration->id,
            'external_id' => '15',
            'subject' => 'Updated Story',
            'status' => 'Ready',
        ]);

        $this->assertSame(
            1,
            UserStory::withTrashed()
                ->where('integration_id', $integration->id)
                ->where('external_id', '15')
                ->count()
        );
    }

    public function test_webhook_soft_deletes_story(): void
    {
        $integration = Integration::create([
            'name' => 'Test Taiga',
            'provider' => 'taiga',
            'base_url' => 'http://taiga.test',
            'is_active' => true,
        ]);

        Project::create([
            'integration_id' => $integration->id,
            'external_id' => '100',
            'name' => 'Risk Tool',
        ]);

        $this->signedPost([
            'type' => 'userstory',
            'action' => 'create',
            'data' => [
                'id' => 15,
                'project' => 100,
                'subject' => 'Story To Delete',
            ],
        ])->assertOk();

        $story = UserStory::query()
            ->where('integration_id', $integration->id)
            ->where('external_id', '15')
            ->firstOrFail();

        $this->signedPost([
            'type' => 'userstory',
            'action' => 'delete',
            'data' => [
                'id' => 15,
            ],
        ])->assertOk()
          ->assertJson([
              'message' => 'User Story deleted successfully.',
          ]);

        // The story should be hidden from normal queries.
        $this->assertNull(
            UserStory::find($story->id)
        );

        // The original record must remain soft-deleted.
        $this->assertTrue(
            UserStory::withTrashed()
                ->findOrFail($story->id)
                ->trashed()
        );

        $this->assertDatabaseHas('user_stories', [
            'id' => $story->id,
            'integration_id' => $integration->id,
            'external_id' => '15',
        ]);
    }
}
