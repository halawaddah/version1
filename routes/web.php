<?php

use App\Http\Controllers\Admin\PermissionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\UserStoryController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

/*
|--------------------------------------------------------------------------
| Authenticated Routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/dashboard',
        [DashboardController::class, 'index']
    )->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Projects
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/projects',
        [ProjectController::class, 'index']
    )
        ->middleware('permission:projects.view')
        ->name('projects.index');

    Route::get(
        '/projects/{project}',
        [ProjectController::class, 'show']
    )
        ->middleware('permission:projects.view')
        ->name('projects.show');

    /*
    |--------------------------------------------------------------------------
    | User Stories
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/user-stories',
        [UserStoryController::class, 'index']
    )
        ->middleware('permission:user-stories.view')
        ->name('user-stories.index');

    Route::get(
        '/user-stories/{userStory}',
        [UserStoryController::class, 'show']
    )
        ->middleware('permission:user-stories.view')
        ->name('user-stories.show');

    /*
    |--------------------------------------------------------------------------
    | Profile
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/profile',
        [ProfileController::class, 'edit']
    )->name('profile.edit');

    Route::patch(
        '/profile',
        [ProfileController::class, 'update']
    )->name('profile.update');

    Route::delete(
        '/profile',
        [ProfileController::class, 'destroy']
    )->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| User Management - RBAC Protected
|--------------------------------------------------------------------------
*/

Route::middleware('auth')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get(
            '/users',
            [AdminUserController::class, 'index']
        )
            ->middleware('permission:users.view')
            ->name('users.index');

        Route::get(
            '/users/create',
            [AdminUserController::class, 'create']
        )
            ->middleware('permission:users.create')
            ->name('users.create');

        Route::post(
            '/users',
            [AdminUserController::class, 'store']
        )
            ->middleware('permission:users.create')
            ->name('users.store');

        Route::get(
            '/users/{user}/edit',
            [AdminUserController::class, 'edit']
        )
            ->middleware('permission:users.edit')
            ->name('users.edit');

        Route::put(
            '/users/{user}',
            [AdminUserController::class, 'update']
        )
            ->middleware('permission:users.edit')
            ->name('users.update');

        Route::delete(
            '/users/{user}',
            [AdminUserController::class, 'destroy']
        )
            ->middleware('permission:users.delete')
            ->name('users.destroy');
    });

/*
|--------------------------------------------------------------------------
| Roles Management - RBAC Protected
|--------------------------------------------------------------------------
*/

Route::middleware('auth')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get(
            '/roles',
            [RoleController::class, 'index']
        )
            ->middleware('permission:roles.view')
            ->name('roles.index');

        Route::get(
            '/roles/{role}/edit',
            [RoleController::class, 'edit']
        )
            ->middleware('permission:roles.manage')
            ->name('roles.edit');

        Route::put(
            '/roles/{role}',
            [RoleController::class, 'update']
        )
            ->middleware('permission:roles.manage')
            ->name('roles.update');
    });

/*
|--------------------------------------------------------------------------
| Permission Management - RBAC Protected
|--------------------------------------------------------------------------
*/

Route::middleware('auth')
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        Route::get(
            '/permissions',
            [PermissionController::class, 'index']
        )
            ->middleware('permission:permissions.manage')
            ->name('permissions.index');

        Route::get(
            '/permissions/create',
            [PermissionController::class, 'create']
        )
            ->middleware('permission:permissions.manage')
            ->name('permissions.create');

        Route::post(
            '/permissions',
            [PermissionController::class, 'store']
        )
            ->middleware('permission:permissions.manage')
            ->name('permissions.store');

        Route::get(
            '/permissions/{permission}/edit',
            [PermissionController::class, 'edit']
        )
            ->middleware('permission:permissions.manage')
            ->name('permissions.edit');

        Route::put(
            '/permissions/{permission}',
            [PermissionController::class, 'update']
        )
            ->middleware('permission:permissions.manage')
            ->name('permissions.update');

        Route::delete(
            '/permissions/{permission}',
            [PermissionController::class, 'destroy']
        )
            ->middleware('permission:permissions.manage')
            ->name('permissions.destroy');
    });

/*
|--------------------------------------------------------------------------
| Integration Management - RBAC Protected
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    Route::get(
        '/integrations',
        [IntegrationController::class, 'index']
    )
        ->middleware('permission:integrations.view')
        ->name('integrations.index');

    Route::post(
        '/integrations/{integration}/sync',
        [IntegrationController::class, 'sync']
    )
        ->middleware('permission:integrations.manage')
        ->name('integrations.sync');
});

/*
|--------------------------------------------------------------------------
| Administrator Routes
|--------------------------------------------------------------------------
*/

Route::middleware(['auth', 'admin'])->group(function () {

    Route::get('/admin', function () {
        return 'Admin Area - Access Granted';
    })->name('admin');
});

/*
|--------------------------------------------------------------------------
| Authentication Routes
|--------------------------------------------------------------------------
*/

require __DIR__.'/auth.php';
