<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateRolePermissionsRequest;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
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
}
