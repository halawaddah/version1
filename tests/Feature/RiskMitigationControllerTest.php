<?php

namespace Tests\Feature;

use App\DTOs\UserStoryData;
use App\Models\AiModelConfig;
use App\Models\Integration;
use App\Models\Permission;
use App\Models\Project;
use App\Models\RiskAssessment;
use App\Models\Role;
use App\Models\User;
use App\Services\AI\Contracts\StructuredOutputProviderInterface;
use App\Services\AI\LlmProviderManager;
use App\Services\UserStorySyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class RiskMitigationControllerTest extends TestCase
{
    use RefreshDatabase;

    private function actor(array $permissions): User
    {
        $role = Role::create(['name' => 'Mitigation Role '.uniqid(), 'slug' => 'mitigation-'.uniqid()]);
        foreach ($permissions as $slug) {
            $permission = Permission::firstOrCreate(['slug' => $slug], ['name' => $slug, 'is_system' => true]);
            $role->permissions()->attach($permission);
        }
        return User::factory()->create(['role' => $role->slug, 'status' => 'active']);
    }

    private function finding(): array
    {
        $integration = Integration::create(['name' => 'Mitigation UI', 'provider' => 'taiga']);
        Project::create(['integration_id' => $integration->id, 'external_id' => 'pr1', 'name' => 'Project']);
        $story = app(UserStorySyncService::class)->sync($integration, new UserStoryData(
            externalId: 'us1', externalProjectId: 'pr1', subject: 'Secure login',
            description: 'Users must log in securely.', status: 'New'
        ));
        $model = AiModelConfig::create([
            'name' => 'Fake model', 'provider' => 'openai', 'model' => 'test-model',
            'api_key' => 'dummy-key', 'is_active' => true,
        ]);
        $assessment = RiskAssessment::create([
            'user_story_id' => $story->id, 'ai_model_config_id' => $model->id, 'status' => 'completed',
        ]);
        $finding = $assessment->findings()->create([
            'type' => 'Requirement risk', 'description' => 'Acceptance criteria are missing.',
        ]);
        return [$story, $assessment, $finding];
    }

    private function url($story, $finding): string
    {
        return route('risk-mitigations.store', [$story, $finding]);
    }

    public function test_authorized_user_generates_unapproved_draft(): void
    {
        [$story, $assessment, $finding] = $this->finding();
        $actor = $this->actor(['mitigations.manage', 'user-stories.view']);

        $provider = Mockery::mock(StructuredOutputProviderInterface::class);
        $provider->shouldReceive('generateStructured')->once()->andReturn([
            'recommendations' => [[
                'recommendation' => 'Clarify the missing acceptance criteria with the product owner.',
                'rationale' => 'The current story contains insufficient acceptance criteria.',
            ]],
        ]);
        $manager = Mockery::mock(LlmProviderManager::class);
        $manager->shouldReceive('resolve')->once()->andReturn($provider);
        $this->app->instance(LlmProviderManager::class, $manager);

        $this->actingAs($actor)->post($this->url($story, $finding))
            ->assertRedirect(route('user-stories.show', ['userStory' => $story, 'assessment' => $assessment->id]));
        $this->assertDatabaseHas('risk_mitigations', [
            'risk_finding_id' => $finding->id, 'status' => 'draft',
            'created_by' => $actor->id, 'source' => 'ai',
        ]);
        $this->actingAs($actor)->get(route('user-stories.show', ['userStory' => $story, 'assessment' => $assessment->id]))
            ->assertOk()->assertSee('Clarify the missing acceptance criteria');
    }

    public function test_unauthorized_user_cannot_generate(): void
    {
        [$story, , $finding] = $this->finding();
        $this->actingAs($this->actor(['user-stories.view']))
            ->post($this->url($story, $finding))->assertForbidden();
        $this->assertDatabaseCount('risk_mitigations', 0);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        [$story, , $finding] = $this->finding();
        $this->post($this->url($story, $finding))->assertRedirect(route('login'));
    }

    public function test_finding_from_other_story_is_not_accessible(): void
    {
        [$story, , $finding] = $this->finding();
        $another = $story->replicate();
        $another->external_id = 'other-user-story';
        $another->save();
        $this->actingAs($this->actor(['mitigations.manage']))
            ->post($this->url($another, $finding))->assertNotFound();
        $this->assertDatabaseCount('risk_mitigations', 0);
    }

    public function test_existing_draft_is_preserved_and_duplicate_generation_rejected(): void
    {
        [$story, , $finding] = $this->finding();
        $finding->mitigations()->create(['recommendation' => 'Existing draft recommendation.']);
        $this->actingAs($this->actor(['mitigations.manage']))
            ->post($this->url($story, $finding))->assertSessionHas('error');
        $this->assertDatabaseCount('risk_mitigations', 1);
    }

    public function test_user_without_generation_permission_can_read_existing_drafts(): void
    {
        [$story, $assessment, $finding] = $this->finding();
        $finding->mitigations()->create([
            'recommendation' => 'Document a clear acceptance criteria checklist.',
            'rationale' => 'Missing requirements may lead to incorrect implementation.',
        ]);
        $this->actingAs($this->actor(['user-stories.view']))
            ->get(route('user-stories.show', ['userStory' => $story, 'assessment' => $assessment->id]))
            ->assertOk()
            ->assertSee('Document a clear acceptance criteria checklist.')
            ->assertDontSee('Generate Mitigations');
    }
}
