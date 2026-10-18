<?php

namespace Tests\Feature\Admin;

use App\Models\AiModelConfig;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AiModelConfigControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(bool $authorized = true): User
    {
        $role = Role::create([
            'name' => $authorized
                ? 'AI Configuration Manager'
                : 'Restricted Analyst',
            'slug' => $authorized
                ? 'ai-configuration-manager'
                : 'restricted-analyst',
            'description' => 'Test role.',
        ]);

        if ($authorized) {
            $permission = Permission::create([
                'name' => 'Manage AI Models',
                'slug' => 'ai-model-config.manage',
                'description' => 'Manage AI model configurations.',
                'is_system' => true,
            ]);

            $role->permissions()->attach($permission->id);
        }

        return User::factory()->create([
            'role' => $role->slug,
            'status' => 'active',
        ]);
    }

    private function createModel(
        string $name,
        bool $active = true
    ): AiModelConfig {
        return AiModelConfig::create([
            'name' => $name,
            'provider' => 'gemini',
            'model' => 'test-gemini-model',
            'is_active' => $active,
        ]);
    }

    public function test_authorized_user_can_create_active_model(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->post(
            route('admin.ai-model-configs.store'),
            [
                'name' => 'Test Gemini',
                'provider' => 'gemini',
                'model' => 'test-model',
                'is_active' => '1',
            ]
        );

        $response
            ->assertRedirect(route('admin.ai-model-configs.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('ai_model_configs', [
            'name' => 'Test Gemini',
            'provider' => 'gemini',
            'is_active' => true,
        ]);
    }

    public function test_multiple_models_can_be_active(): void
    {
        $user = $this->createUser();

        $first = $this->createModel('First Gemini', true);

        $response = $this->actingAs($user)->post(
            route('admin.ai-model-configs.store'),
            [
                'name' => 'Second OpenAI',
                'provider' => 'openai',
                'model' => 'test-openai-model',
                'is_active' => '1',
            ]
        );

        $response->assertRedirect(
            route('admin.ai-model-configs.index')
        );

        $this->assertTrue($first->fresh()->is_active);

        $this->assertDatabaseHas('ai_model_configs', [
            'name' => 'Second OpenAI',
            'is_active' => true,
        ]);

        $this->assertSame(
            2,
            AiModelConfig::where('is_active', true)->count()
        );
    }

    public function test_activating_model_does_not_deactivate_others(): void
    {
        $user = $this->createUser();

        $first = $this->createModel('First Model', true);
        $second = $this->createModel('Second Model', false);

        $response = $this->actingAs($user)->patch(
            route('admin.ai-model-configs.activate', $second)
        );

        $response->assertRedirect(
            route('admin.ai-model-configs.index')
        );

        $this->assertTrue($first->fresh()->is_active);
        $this->assertTrue($second->fresh()->is_active);
    }

    public function test_deactivating_model_does_not_affect_others(): void
    {
        $user = $this->createUser();

        $first = $this->createModel('First Model', true);
        $second = $this->createModel('Second Model', true);

        $response = $this->actingAs($user)->patch(
            route('admin.ai-model-configs.deactivate', $first)
        );

        $response->assertRedirect(
            route('admin.ai-model-configs.index')
        );

        $this->assertFalse($first->fresh()->is_active);
        $this->assertTrue($second->fresh()->is_active);
    }

    public function test_updating_model_preserves_other_active_models(): void
    {
        $user = $this->createUser();

        $first = $this->createModel('First Model', true);
        $second = $this->createModel('Second Model', false);

        $response = $this->actingAs($user)->put(
            route('admin.ai-model-configs.update', $second),
            [
                'name' => 'Updated Second Model',
                'provider' => 'gemini',
                'model' => 'updated-model',
                'is_active' => '1',
            ]
        );

        $response->assertRedirect(
            route('admin.ai-model-configs.index')
        );

        $this->assertTrue($first->fresh()->is_active);
        $this->assertTrue($second->fresh()->is_active);

        $this->assertSame(
            'Updated Second Model',
            $second->fresh()->name
        );
    }

    public function test_blank_api_key_keeps_existing_key(): void
    {
        $user = $this->createUser();

        $model = AiModelConfig::create([
            'name' => 'Secure Model',
            'provider' => 'openai',
            'model' => 'test-model',
            'api_key' => 'test-secret-key',
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->put(
            route('admin.ai-model-configs.update', $model),
            [
                'name' => 'Updated Secure Model',
                'provider' => 'openai',
                'model' => 'test-model',
                'api_key' => '',
                'is_active' => '1',
            ]
        );

        $response->assertRedirect(
            route('admin.ai-model-configs.index')
        );

        $this->assertSame(
            'test-secret-key',
            $model->fresh()->api_key
        );

        $this->assertNotSame(
            'test-secret-key',
            $model->fresh()->getRawOriginal('api_key')
        );
    }

    public function test_unauthorized_user_cannot_manage_models(): void
    {
        $user = $this->createUser(false);

        $response = $this->actingAs($user)->post(
            route('admin.ai-model-configs.store'),
            [
                'name' => 'Unauthorized Model',
                'provider' => 'gemini',
                'model' => 'test-model',
                'is_active' => '1',
            ]
        );

        $response->assertForbidden();

        $this->assertDatabaseCount('ai_model_configs', 0);
    }

    public function test_guest_cannot_manage_models(): void
    {
        $response = $this->get(
            route('admin.ai-model-configs.index')
        );

        $response->assertRedirect(route('login'));
    }
}
