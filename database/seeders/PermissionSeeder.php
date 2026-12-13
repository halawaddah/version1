<?php

namespace Database\Seeders;

use App\Models\Permission;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            /*
            |--------------------------------------------------------------------------
            | Sprint 1 - User Management
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'View Users',
                'slug' => 'users.view',
                'description' => 'View system users.',
                'is_system' => true,
            ],
            [
                'name' => 'Create Users',
                'slug' => 'users.create',
                'description' => 'Create new system users.',
                'is_system' => true,
            ],
            [
                'name' => 'Edit Users',
                'slug' => 'users.edit',
                'description' => 'Edit existing system users.',
                'is_system' => true,
            ],
            [
                'name' => 'Delete Users',
                'slug' => 'users.delete',
                'description' => 'Delete system users.',
                'is_system' => true,
            ],

            /*
            |--------------------------------------------------------------------------
            | Sprint 1 - Roles & Permissions
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'View Roles',
                'slug' => 'roles.view',
                'description' => 'View roles and assigned permissions.',
                'is_system' => true,
            ],
            [
                'name' => 'Manage Roles',
                'slug' => 'roles.manage',
                'description' => 'Create, edit, and manage roles.',
                'is_system' => true,
            ],
            [
                'name' => 'Manage Permissions',
                'slug' => 'permissions.manage',
                'description' => 'Create, edit, delete, and assign permissions.',
                'is_system' => true,
            ],

            /*
            |--------------------------------------------------------------------------
            | Sprint 1 - Agile Integrations
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'View Integrations',
                'slug' => 'integrations.view',
                'description' => 'View connected Agile platform integrations.',
                'is_system' => true,
            ],
            [
                'name' => 'Manage Integrations',
                'slug' => 'integrations.manage',
                'description' => 'Configure and synchronize Agile platform integrations.',
                'is_system' => true,
            ],

            /*
            |--------------------------------------------------------------------------
            | Sprint 1 - Projects & User Stories
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'View Projects',
                'slug' => 'projects.view',
                'description' => 'View synchronized projects.',
                'is_system' => true,
            ],
            [
                'name' => 'View User Stories',
                'slug' => 'user-stories.view',
                'description' => 'View synchronized user stories.',
                'is_system' => true,
            ],

            /*
            |--------------------------------------------------------------------------
            | Sprint 2 - AI Model Configuration
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'Manage AI Model Configuration',
                'slug' => 'ai-model-config.manage',
                'description' => 'Manage LLM API keys, models, endpoints, and request parameters.',
                'is_system' => true,
            ],

            /*
            |--------------------------------------------------------------------------
            | Sprint 2 - Prompt Management
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'Manage Prompt Templates',
                'slug' => 'prompt-templates.manage',
                'description' => 'Create, update, and manage AI prompt templates and their versions.',
                'is_system' => true,
            ],

            /*
            |--------------------------------------------------------------------------
            | Sprint 2 - Risk Assessment
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'Run Risk Assessment',
                'slug' => 'risk-assessments.run',
                'description' => 'Run AI risk assessments for user stories.',
                'is_system' => true,
            ],
            [
                'name' => 'View Risk Assessments',
                'slug' => 'risk-assessments.view',
                'description' => 'View AI risk assessment results.',
                'is_system' => true,
            ],

            /*
            |--------------------------------------------------------------------------
            | Future Sprints
            |--------------------------------------------------------------------------
            */

            [
                'name' => 'Review Risk Assessments',
                'slug' => 'risk-assessments.review',
                'description' => 'Review, approve, reject, or modify risk assessments.',
                'is_system' => true,
            ],
            [
                'name' => 'Approve Risk Assessments',
                'slug' => 'risk-assessments.approve',
                'description' => 'Independently approve risk scores after human review.',
                'is_system' => true,
            ],
            [
                'name' => 'Manage Mitigations',
                'slug' => 'mitigations.manage',
                'description' => 'Create and update mitigation recommendations.',
                'is_system' => true,
            ],
            [
                'name' => 'Approve Mitigations',
                'slug' => 'mitigations.approve',
                'description' => 'Independently approve revised mitigation recommendations.',
                'is_system' => true,
            ],
            [
                'name' => 'Track Mitigation Execution',
                'slug' => 'mitigations.execute',
                'description' => 'Activate and update execution status of approved mitigation actions.',
                'is_system' => true,
            ],
            [
                'name' => 'View Risk Dashboard',
                'slug' => 'dashboard.risks.view',
                'description' => 'View risk dashboard and risk matrix.',
                'is_system' => true,
            ],
            [
                'name' => 'Generate Reports',
                'slug' => 'reports.generate',
                'description' => 'Generate and export risk reports.',
                'is_system' => true,
            ],
            [
                'name' => 'View Audit Log',
                'slug' => 'audit.view',
                'description' => 'View system audit and governance history.',
                'is_system' => true,
            ],
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                ['slug' => $permission['slug']],
                $permission
            );
        }
    }
}
