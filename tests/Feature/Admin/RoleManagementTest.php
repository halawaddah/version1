<?php

namespace Tests\Feature\Admin;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createAuthorizedUser(): User
    {
        $manageRolesPermission = Permission::query()->create([
            'name' => 'Manage Roles',
            'slug' => 'roles.manage',
            'description' => 'Create, update, and delete roles.',
            'is_system' => true,
        ]);

        $adminRole = Role::query()->create([
            'name' => 'Administrator',
            'slug' => 'administrator',
            'description' => 'System administrator.',
        ]);

        $adminRole->permissions()->attach(
            $manageRolesPermission->id
        );

        return User::factory()->create([
            'role' => $adminRole->slug,
            'status' => 'active',
        ]);
    }

    public function test_authorized_user_can_create_role_with_permissions(): void
    {
        $user = $this->createAuthorizedUser();

        $permission = Permission::query()->create([
            'name' => 'View Projects',
            'slug' => 'projects.view',
            'description' => 'View projects.',
            'is_system' => true,
        ]);

        $response = $this
            ->actingAs($user)
            ->post(route('admin.roles.store'), [
                'name' => 'Project Manager',
                'description' => 'Manages project activities.',
                'permissions' => [
                    $permission->id,
                ],
            ]);

        $response
            ->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas(
                'success',
                'Role created successfully.'
            );

        $this->assertDatabaseHas('roles', [
            'name' => 'Project Manager',
            'slug' => 'project-manager',
            'description' => 'Manages project activities.',
        ]);

        $role = Role::query()
            ->where('slug', 'project-manager')
            ->firstOrFail();

        $this->assertDatabaseHas('permission_role', [
            'role_id' => $role->id,
            'permission_id' => $permission->id,
        ]);
    }

    public function test_authorized_user_can_delete_unused_role(): void
    {
        $user = $this->createAuthorizedUser();

        $role = Role::query()->create([
            'name' => 'Temporary Role',
            'slug' => 'temporary-role',
            'description' => 'Temporary role for testing.',
        ]);

        $response = $this
            ->actingAs($user)
            ->delete(route('admin.roles.destroy', $role));

        $response
            ->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas(
                'success',
                "Role {$role->name} deleted successfully."
            );

        $this->assertDatabaseMissing('roles', [
            'id' => $role->id,
        ]);
    }

    public function test_role_assigned_to_user_cannot_be_deleted(): void
    {
        $user = $this->createAuthorizedUser();

        $role = Role::query()->create([
            'name' => 'System Analyst',
            'slug' => 'system-analyst',
            'description' => 'System analyst role.',
        ]);

        User::factory()->create([
            'role' => $role->slug,
            'status' => 'active',
        ]);

        $response = $this
            ->actingAs($user)
            ->delete(route('admin.roles.destroy', $role));

        $response
            ->assertRedirect(route('admin.roles.index'))
            ->assertSessionHas(
                'error',
                "The role {$role->name} cannot be deleted because it is assigned to one or more users."
            );

        $this->assertDatabaseHas('roles', [
            'id' => $role->id,
            'slug' => 'system-analyst',
        ]);
    }
}
