<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateRolePermissionsRequest;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::query()
            ->with('permissions')
            ->orderBy('name')
            ->get();

        return view('admin.roles.index', [
            'roles' => $roles,
        ]);
    }

    public function create(): View
    {
        $permissions = Permission::query()
            ->orderBy('name')
            ->get();

        return view('admin.roles.create', [
            'permissions' => $permissions,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => [
                'required',
                'string',
                'max:255',
                'unique:roles,name',
            ],
            'description' => [
                'nullable',
                'string',
                'max:1000',
            ],
            'permissions' => [
                'nullable',
                'array',
            ],
            'permissions.*' => [
                'integer',
                'exists:permissions,id',
            ],
        ]);

        $baseSlug = Str::slug($validated['name']);

        if ($baseSlug === '') {
            return back()
                ->withInput()
                ->withErrors([
                    'name' => 'The role name must contain characters that can be used to create a valid role identifier.',
                ]);
        }

        $slug = $baseSlug;
        $counter = 2;

        while (Role::query()->where('slug', $slug)->exists()) {
            $slug = "{$baseSlug}-{$counter}";
            $counter++;
        }

        DB::transaction(function () use ($validated, $slug): void {
            $role = Role::query()->create([
                'name' => $validated['name'],
                'slug' => $slug,
                'description' => $validated['description'] ?? null,
            ]);

            $role->permissions()->sync(
                $validated['permissions'] ?? []
            );
        });

        return redirect()
            ->route('admin.roles.index')
            ->with(
                'success',
                'Role created successfully.'
            );
    }

    public function edit(Role $role): View
    {
        $permissions = Permission::query()
            ->orderBy('name')
            ->get();

        $role->load('permissions');

        return view('admin.roles.edit', [
            'role' => $role,
            'permissions' => $permissions,
        ]);
    }

    public function update(
        UpdateRolePermissionsRequest $request,
        Role $role
    ): RedirectResponse {
        $role->permissions()->sync(
            $request->validated('permissions') ?? []
        );

        return redirect()
            ->route('admin.roles.index')
            ->with(
                'success',
                "Permissions for {$role->name} updated successfully."
            );
    }

    public function destroy(Role $role): RedirectResponse
    {
        $isAssigned = User::query()
            ->where('role', $role->slug)
            ->exists();

        if ($isAssigned) {
            return redirect()
                ->route('admin.roles.index')
                ->with(
                    'error',
                    "The role {$role->name} cannot be deleted because it is assigned to one or more users."
                );
        }

        DB::transaction(function () use ($role): void {
            $role->permissions()->detach();
            $role->delete();
        });

        return redirect()
            ->route('admin.roles.index')
            ->with(
                'success',
                "Role {$role->name} deleted successfully."
            );
    }
}
