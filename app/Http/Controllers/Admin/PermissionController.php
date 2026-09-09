<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StorePermissionRequest;
use App\Http\Requests\Admin\UpdatePermissionRequest;
use App\Models\Permission;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PermissionController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Display Permissions
    |--------------------------------------------------------------------------
    */

    public function index(): View
    {
        $permissions = Permission::query()
            ->withCount('roles')
            ->orderBy('name')
            ->paginate(15);

        return view('admin.permissions.index', [
            'permissions' => $permissions,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Create Permission Form
    |--------------------------------------------------------------------------
    */

    public function create(): View
    {
        return view('admin.permissions.create');
    }

    /*
    |--------------------------------------------------------------------------
    | Store Permission
    |--------------------------------------------------------------------------
    */

    public function store(
        StorePermissionRequest $request
    ): RedirectResponse {
        Permission::create(
            $request->validated()
        );

        return redirect()
            ->route('admin.permissions.index')
            ->with(
                'success',
                'Permission created successfully.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Edit Permission Form
    |--------------------------------------------------------------------------
    */

    public function edit(Permission $permission): View
    {
        return view('admin.permissions.edit', [
            'permission' => $permission,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Update Permission
    |--------------------------------------------------------------------------
    */

    public function update(
        UpdatePermissionRequest $request,
        Permission $permission
    ): RedirectResponse {
        $permission->update(
            $request->validated()
        );

        return redirect()
            ->route('admin.permissions.index')
            ->with(
                'success',
                'Permission updated successfully.'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | Delete Permission
    |--------------------------------------------------------------------------
    */

    public function destroy(
        Permission $permission
    ): RedirectResponse {

        /*
        |--------------------------------------------------------------------------
        | Detach Permission From Roles
        |--------------------------------------------------------------------------
        */

        $permission->roles()->detach();

        /*
        |--------------------------------------------------------------------------
        | Delete Permission
        |--------------------------------------------------------------------------
        */

        $permission->delete();

        return redirect()
            ->route('admin.permissions.index')
            ->with(
                'success',
                'Permission deleted successfully.'
            );
    }
}
