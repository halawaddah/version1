<?php



use App\Http\Controllers\Admin\AiModelConfigController;

use App\Http\Controllers\Admin\PermissionController;

use App\Http\Controllers\Admin\PromptTemplateController;

use App\Http\Controllers\Admin\RoleController;

use App\Http\Controllers\Admin\UserController as AdminUserController;

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\RiskDashboardController;
use App\Http\Controllers\RiskReportController;

use App\Http\Controllers\IntegrationController;

use App\Http\Controllers\ProfileController;

use App\Http\Controllers\ProjectController;
use App\Http\Controllers\RiskMitigationExecutionController;

use App\Http\Controllers\RiskAssessmentController;
use App\Http\Controllers\RiskFindingReviewController;
use App\Http\Controllers\RiskMitigationController;
use App\Http\Controllers\RiskMitigationReviewController;

use App\Http\Controllers\UserStoryController;

use Illuminate\Support\Facades\Route;



/*

|--------------------------------------------------------------------------

| Public Routes

|--------------------------------------------------------------------------

*/



Route::redirect('/', '/login');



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



    Route::get('/risk-dashboard', [RiskDashboardController::class, 'index'])
        ->middleware('permission:dashboard.risks.view')
        ->name('risk-dashboard.index');

    Route::get('/risk-reports', [RiskReportController::class, 'index'])
        ->middleware('permission:reports.generate')
        ->name('risk-reports.index');

    Route::get('/risk-reports/export', [RiskReportController::class, 'export'])
        ->middleware('permission:reports.generate')
        ->name('risk-reports.export');

    Route::get('/risk-reports/export/pdf', [RiskReportController::class, 'exportPdf'])
        ->middleware('permission:reports.generate')
        ->name('risk-reports.export.pdf');

    Route::get('/risk-reports/export/excel', [RiskReportController::class, 'exportExcel'])
        ->middleware('permission:reports.generate')
        ->name('risk-reports.export.excel');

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

    | Risk Assessments 

    |--------------------------------------------------------------------------

    |

    | EPC-02 - AI Risk Assessment Engine

    |

    */



    Route::get(

        '/risk-assessments',

        [RiskAssessmentController::class, 'index']

    )

        ->middleware('permission:risk-assessments.view')

        ->name('risk-assessments.index');



    Route::post(

        '/user-stories/{userStory}/risk-assessments',

        [RiskAssessmentController::class, 'store']

    )

        ->middleware('permission:risk-assessments.run')

        ->name('risk-assessments.store');



    // Sprint 3: score editing and independent approval have separate permissions.
    Route::patch('/user-stories/{userStory}/risk-findings/{riskFinding}/review',
        [RiskFindingReviewController::class, 'update'])
        ->middleware('permission:risk-assessments.review')
        ->name('risk-findings.review.update');

    Route::post('/user-stories/{userStory}/risk-findings/{riskFinding}/approve',
        [RiskFindingReviewController::class, 'approve'])
        ->middleware('permission:risk-assessments.approve')
        ->name('risk-findings.review.approve');

    // Sprint 4: generate unapproved mitigation drafts for one finding.
    Route::post('/user-stories/{userStory}/risk-findings/{riskFinding}/mitigations',
        [RiskMitigationController::class, 'store'])
        ->middleware('permission:mitigations.manage')
        ->name('risk-mitigations.store');

    Route::patch('/user-stories/{userStory}/risk-findings/{riskFinding}/mitigations/{riskMitigation}/review',
        [RiskMitigationReviewController::class, 'update'])
        ->middleware('permission:mitigations.manage')
        ->name('risk-mitigations.review.update');

    Route::post('/user-stories/{userStory}/risk-findings/{riskFinding}/mitigations/{riskMitigation}/approve',
        [RiskMitigationReviewController::class, 'approve'])
        ->middleware('permission:mitigations.approve')
        ->name('risk-mitigations.review.approve');

    // US-31: execution progress is distinct from recommendation approval.
    Route::post('/user-stories/{userStory}/risk-findings/{riskFinding}/mitigations/{riskMitigation}/execution',
        [RiskMitigationExecutionController::class, 'activate'])
        ->middleware('permission:mitigations.execute')
        ->name('risk-mitigations.execution.activate');

    Route::patch('/user-stories/{userStory}/risk-findings/{riskFinding}/mitigations/{riskMitigation}/execution',
        [RiskMitigationExecutionController::class, 'update'])
        ->middleware('permission:mitigations.execute')
        ->name('risk-mitigations.execution.update');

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



        Route::patch(
            '/users/{user}/status',
            [AdminUserController::class, 'toggleStatus']
        )
            ->middleware('permission:users.edit')
            ->name('users.toggle-status');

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

            '/roles/create',

            [RoleController::class, 'create']

        )

            ->middleware('permission:roles.manage')

            ->name('roles.create');



        Route::post(

            '/roles',

            [RoleController::class, 'store']

        )

            ->middleware('permission:roles.manage')

            ->name('roles.store');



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



        Route::delete(

            '/roles/{role}',

            [RoleController::class, 'destroy']

        )

            ->middleware('permission:roles.manage')

            ->name('roles.destroy');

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

| AI Model Configuration 

|--------------------------------------------------------------------------

*/



Route::middleware('auth')

    ->prefix('admin')

    ->name('admin.')

    ->group(function () {



        Route::get(

            '/ai-model-configs',

            [AiModelConfigController::class, 'index']

        )

            ->middleware('permission:ai-model-config.manage')

            ->name('ai-model-configs.index');



        Route::get(

            '/ai-model-configs/create',

            [AiModelConfigController::class, 'create']

        )

            ->middleware('permission:ai-model-config.manage')

            ->name('ai-model-configs.create');



        Route::post(

            '/ai-model-configs',

            [AiModelConfigController::class, 'store']

        )

            ->middleware('permission:ai-model-config.manage')

            ->name('ai-model-configs.store');



        Route::get(

            '/ai-model-configs/{aiModelConfig}/edit',

            [AiModelConfigController::class, 'edit']

        )

            ->middleware('permission:ai-model-config.manage')

            ->name('ai-model-configs.edit');



        Route::put(

            '/ai-model-configs/{aiModelConfig}',

            [AiModelConfigController::class, 'update']

        )

            ->middleware('permission:ai-model-config.manage')

            ->name('ai-model-configs.update');



        Route::patch(

            '/ai-model-configs/{aiModelConfig}/activate',

            [AiModelConfigController::class, 'activate']

        )

            ->middleware('permission:ai-model-config.manage')

            ->name('ai-model-configs.activate');



        Route::patch(

            '/ai-model-configs/{aiModelConfig}/deactivate',

            [AiModelConfigController::class, 'deactivate']

        )

            ->middleware('permission:ai-model-config.manage')

            ->name('ai-model-configs.deactivate');



        Route::delete(

            '/ai-model-configs/{aiModelConfig}',

            [AiModelConfigController::class, 'destroy']

        )

            ->middleware('permission:ai-model-config.manage')

            ->name('ai-model-configs.destroy');

    });



/*

|--------------------------------------------------------------------------

| Prompt Template Management 

|--------------------------------------------------------------------------

*/



Route::middleware('auth')

    ->prefix('admin')

    ->name('admin.')

    ->group(function () {



        Route::get(

            '/prompt-templates',

            [PromptTemplateController::class, 'index']

        )

            ->middleware('permission:prompt-templates.manage')

            ->name('prompt-templates.index');



        Route::get(

            '/prompt-templates/create',

            [PromptTemplateController::class, 'create']

        )

            ->middleware('permission:prompt-templates.manage')

            ->name('prompt-templates.create');



        Route::post(

            '/prompt-templates',

            [PromptTemplateController::class, 'store']

        )

            ->middleware('permission:prompt-templates.manage')

            ->name('prompt-templates.store');



        Route::get(

            '/prompt-templates/{promptTemplate}',

            [PromptTemplateController::class, 'show']

        )

            ->middleware('permission:prompt-templates.manage')

            ->name('prompt-templates.show');



        Route::get(

            '/prompt-templates/{promptTemplate}/edit',

            [PromptTemplateController::class, 'edit']

        )

            ->middleware('permission:prompt-templates.manage')

            ->name('prompt-templates.edit');



        Route::put(

            '/prompt-templates/{promptTemplate}',

            [PromptTemplateController::class, 'update']

        )

            ->middleware('permission:prompt-templates.manage')

            ->name('prompt-templates.update');



        Route::post(

            '/prompt-templates/{promptTemplate}/versions',

            [PromptTemplateController::class, 'storeVersion']

        )

            ->middleware('permission:prompt-templates.manage')

            ->name('prompt-templates.versions.store');



        Route::patch(

            '/prompt-templates/{promptTemplate}/activate',

            [PromptTemplateController::class, 'activate']

        )

            ->middleware('permission:prompt-templates.manage')

            ->name('prompt-templates.activate');



        Route::patch(

            '/prompt-templates/{promptTemplate}/deactivate',

            [PromptTemplateController::class, 'deactivate']

        )

            ->middleware('permission:prompt-templates.manage')

            ->name('prompt-templates.deactivate');



        Route::delete(

            '/prompt-templates/{promptTemplate}',

            [PromptTemplateController::class, 'destroy']

        )

            ->middleware('permission:prompt-templates.manage')

            ->name('prompt-templates.destroy');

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

| Administrator Legacy Route

|--------------------------------------------------------------------------

*/



Route::middleware(['auth', 'admin'])->group(function () {



    Route::get('/admin', function () {

        return redirect()->route('dashboard');

    })->name('admin');

});



/*

|--------------------------------------------------------------------------

| Authentication Routes

|--------------------------------------------------------------------------

*/



require __DIR__.'/auth.php';
