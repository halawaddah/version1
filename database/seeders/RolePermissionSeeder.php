<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Administrator
        |--------------------------------------------------------------------------
        | Administrator receives permissions required for
        | Sprint 1 and Sprint 2 only.
        */

        $this->syncPermissions('admin', [
            // Sprint 1 - User Management
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',

            // Sprint 1 - Roles & Permissions
            'roles.view',
            'roles.manage',
            'permissions.manage',

            // Sprint 1 - Agile Integration
            'integrations.view',
            'integrations.manage',

            // Sprint 1 - Projects & User Stories
            'projects.view',
            'user-stories.view',

            // Sprint 2 - AI Model Configuration
            'ai-model-config.manage',

            // Sprint 2 - Prompt Management
            'prompt-templates.manage',

            // Sprint 2 - AI Risk Assessment
            'risk-assessments.run',
            'risk-assessments.view',

            /*
            |--------------------------------------------------------------------------
            | Future Sprints - Keep Disabled For Now
            |--------------------------------------------------------------------------
            */

            // Sprint 4
            // 'risk-assessments.review',

            // Sprint 3
            // 'mitigations.manage',
            // 'dashboard.risks.view',
            // 'reports.generate',

            // Sprint 3 - independent approval
            'risk-assessments.approve',
            'mitigations.approve', // Sprint 4 independent approval

            // Sprint 4
            // 'audit.view',
        ]);

        /*
        |--------------------------------------------------------------------------
        | System Analyst
        |--------------------------------------------------------------------------
        | Sprint 1 responsibilities:
        | - Agile platform integration
        | - Projects
        | - User Stories
        |
        | Sprint 2 responsibilities:
        | - Run AI analysis
        | - View AI analysis results
        */

        $this->syncPermissions('system-analyst', [
            'integrations.view',
            'integrations.manage',
            'projects.view',
            'user-stories.view',

            // Sprint 2 - AI Risk Assessment
            'risk-assessments.run',
            'risk-assessments.view',
            'risk-assessments.review',
            'mitigations.manage', // Sprint 4 draft generation
        ]);

        /*
        |--------------------------------------------------------------------------
        | Scrum Master
        |--------------------------------------------------------------------------
        */

        $this->syncPermissions('scrum-master', [
            'projects.view',
            'user-stories.view',

            // Sprint 2 - AI Risk Assessment
            'risk-assessments.run',
            'risk-assessments.view',

            /*
            |--------------------------------------------------------------------------
            | Future Sprints
            |--------------------------------------------------------------------------
            */

            // Sprint 4
            // 'risk-assessments.review',

            // Sprint 3
            // 'mitigations.manage',
            // 'dashboard.risks.view',
            // 'reports.generate',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Product Owner
        |--------------------------------------------------------------------------
        */

        $this->syncPermissions('product-owner', [
            'projects.view',
            'user-stories.view',

            // Sprint 2 - AI Risk Assessment
            'risk-assessments.view',

            /*
            |--------------------------------------------------------------------------
            | Future Sprints
            |--------------------------------------------------------------------------
            */

            // Sprint 4
            // 'risk-assessments.review',

            // Sprint 3
            // 'dashboard.risks.view',
            // 'reports.generate',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Developer
        |--------------------------------------------------------------------------
        */

        $this->syncPermissions('developer', [
            'projects.view',
            'user-stories.view',

            // Sprint 2 - AI Risk Assessment
            'risk-assessments.view',

            /*
            |--------------------------------------------------------------------------
            | Future Sprints
            |--------------------------------------------------------------------------
            */

            // Sprint 3
            // 'mitigations.manage',
            // 'dashboard.risks.view',
        ]);

        /*
        |--------------------------------------------------------------------------
        | Standard User
        |--------------------------------------------------------------------------
        */

        $this->syncPermissions('user', [
            'projects.view',
            'user-stories.view',

            // Sprint 2 - AI Risk Assessment
            'risk-assessments.view',

            /*
            |--------------------------------------------------------------------------
            | Future Sprints
            |--------------------------------------------------------------------------
            */

            // Sprint 3
            // 'dashboard.risks.view',
        ]);
    }

    private function syncPermissions(
        string $roleSlug,
        array $permissionSlugs
    ): void {
        $role = Role::where('slug', $roleSlug)->firstOrFail();

        $permissionIds = Permission::whereIn(
            'slug',
            $permissionSlugs
        )
            ->pluck('id')
            ->all();

        $role->permissions()->sync($permissionIds);
    }
}
