<?php

namespace Tests\Feature\Admin;

use App\Models\Permission;
use App\Models\PromptTemplate;
use App\Models\PromptTemplateVersion;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PromptTemplateControllerTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(bool $authorized = true): User
    {
        $role = Role::create([
            'name' => $authorized
                ? 'Prompt Manager'
                : 'Restricted Analyst',
            'slug' => $authorized
                ? 'prompt-manager'
                : 'restricted-analyst',
            'description' => 'Test role.',
        ]);

        if ($authorized) {
            $permission = Permission::create([
                'name' => 'Manage Prompt Templates',
                'slug' => 'prompt-templates.manage',
                'description' => 'Manage prompt templates.',
                'is_system' => true,
            ]);

            $role->permissions()->attach($permission->id);
        }

        return User::factory()->create([
            'role' => $role->slug,
            'status' => 'active',
        ]);
    }

    private function createTemplate(): PromptTemplate
    {
        $template = PromptTemplate::create([
            'name' => 'User Story Risk Analysis',
            'slug' => 'user-story-risk-analysis',
            'description' => 'Analyze User Story risks.',
            'is_active' => true,
        ]);

        $template->versions()->create([
            'version' => 1,
            'content' => 'Version 1: Analyze {{user_story_title}}',
        ]);

        return $template;
    }

    public function test_authorized_user_can_create_template_with_version_one(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->post(
            route('admin.prompt-templates.store'),
            [
                'name' => 'Risk Analysis',
                'slug' => 'risk-analysis',
                'description' => 'Test risk prompt.',
                'content' => 'Analyze {{user_story_title}}',
                'is_active' => '1',
            ]
        );

        $response
            ->assertRedirect(route('admin.prompt-templates.index'))
            ->assertSessionHas('success');

        $template = PromptTemplate::where(
            'slug',
            'risk-analysis'
        )->firstOrFail();

        $this->assertTrue($template->is_active);

        $this->assertDatabaseHas('prompt_template_versions', [
            'prompt_template_id' => $template->id,
            'version' => 1,
            'content' => 'Analyze {{user_story_title}}',
            'created_by' => $user->id,
        ]);

        $this->assertDatabaseCount('prompt_template_versions', 1);
    }

    public function test_it_generates_slug_from_template_name(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)->post(
            route('admin.prompt-templates.store'),
            [
                'name' => 'Security Risk Analysis',
                'content' => 'Analyze security risks.',
                'is_active' => '1',
            ]
        );

        $response->assertRedirect(
            route('admin.prompt-templates.index')
        );

        $this->assertDatabaseHas('prompt_templates', [
            'slug' => 'security-risk-analysis',
        ]);
    }

    public function test_it_creates_new_version_without_overwriting_previous(): void
    {
        $user = $this->createUser();
        $template = $this->createTemplate();

        $response = $this->actingAs($user)->post(
            route(
                'admin.prompt-templates.versions.store',
                $template
            ),
            [
                'content' => 'Version 2: Analyze updated requirements.',
            ]
        );

        $response
            ->assertRedirect(
                route('admin.prompt-templates.show', $template)
            )
            ->assertSessionHas('success');

        $this->assertDatabaseHas('prompt_template_versions', [
            'prompt_template_id' => $template->id,
            'version' => 1,
            'content' => 'Version 1: Analyze {{user_story_title}}',
        ]);

        $this->assertDatabaseHas('prompt_template_versions', [
            'prompt_template_id' => $template->id,
            'version' => 2,
            'content' => 'Version 2: Analyze updated requirements.',
            'created_by' => $user->id,
        ]);

        $this->assertDatabaseCount('prompt_template_versions', 2);

        $this->assertSame(
            2,
            $template->fresh()->latestVersion->version
        );
    }

    public function test_it_increments_version_numbers_sequentially(): void
    {
        $user = $this->createUser();
        $template = $this->createTemplate();

        foreach ([2, 3] as $version) {
            $this->actingAs($user)->post(
                route(
                    'admin.prompt-templates.versions.store',
                    $template
                ),
                [
                    'content' => "Version {$version} content.",
                ]
            )->assertRedirect(
                route('admin.prompt-templates.show', $template)
            );
        }

        $versions = $template->versions()
             ->reorder('version', 'asc')
             ->pluck('version')
             ->all();
        $this->assertSame([1, 2, 3], $versions);
    }

    public function test_updating_template_does_not_change_version_content(): void
    {
        $user = $this->createUser();
        $template = $this->createTemplate();

        $response = $this->actingAs($user)->put(
            route('admin.prompt-templates.update', $template),
            [
                'name' => 'Updated Risk Analysis',
                'description' => 'Updated description.',
                'is_active' => '1',
            ]
        );

        $response->assertRedirect(
            route('admin.prompt-templates.index')
        );

        $this->assertSame(
            'Updated Risk Analysis',
            $template->fresh()->name
        );

        $this->assertDatabaseHas('prompt_template_versions', [
            'prompt_template_id' => $template->id,
            'version' => 1,
            'content' => 'Version 1: Analyze {{user_story_title}}',
        ]);
    }

    public function test_it_activates_and_deactivates_template(): void
    {
        $user = $this->createUser();
        $template = $this->createTemplate();

        $this->actingAs($user)->patch(
            route('admin.prompt-templates.deactivate', $template)
        )->assertRedirect(
            route('admin.prompt-templates.index')
        );

        $this->assertFalse($template->fresh()->is_active);

        $this->actingAs($user)->patch(
            route('admin.prompt-templates.activate', $template)
        )->assertRedirect(
            route('admin.prompt-templates.index')
        );

        $this->assertTrue($template->fresh()->is_active);
    }

    public function test_it_rejects_missing_version_content(): void
    {
        $user = $this->createUser();
        $template = $this->createTemplate();

        $response = $this->actingAs($user)->post(
            route(
                'admin.prompt-templates.versions.store',
                $template
            ),
            [
                'content' => '',
            ]
        );

        $response->assertSessionHasErrors(['content']);

        $this->assertDatabaseCount('prompt_template_versions', 1);
    }

    public function test_it_deletes_template_and_its_versions(): void
    {
        $user = $this->createUser();
        $template = $this->createTemplate();

        $response = $this->actingAs($user)->delete(
            route('admin.prompt-templates.destroy', $template)
        );

        $response->assertRedirect(
            route('admin.prompt-templates.index')
        );

        $this->assertDatabaseMissing('prompt_templates', [
            'id' => $template->id,
        ]);

        $this->assertDatabaseCount('prompt_template_versions', 0);
    }

    public function test_unauthorized_user_cannot_create_template(): void
    {
        $user = $this->createUser(false);

        $response = $this->actingAs($user)->post(
            route('admin.prompt-templates.store'),
            [
                'name' => 'Unauthorized Template',
                'content' => 'Unauthorized content.',
                'is_active' => '1',
            ]
        );

        $response->assertForbidden();

        $this->assertDatabaseCount('prompt_templates', 0);
    }

    public function test_guest_cannot_manage_prompt_templates(): void
    {
        $response = $this->get(
            route('admin.prompt-templates.index')
        );

        $response->assertRedirect(route('login'));
    }
}
