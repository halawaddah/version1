<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class HumanReviewPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Add only the needed Sprint 3 grants. Do not sync or replace existing role permissions.
        foreach ([
            'risk-assessments.review' => [
                'name' => 'Review Risk Assessments',
                'description' => 'Edit evidence-backed risk estimates and record an audit trail.',
            ],
            'risk-assessments.approve' => [
                'name' => 'Approve Risk Assessments',
                'description' => 'Independently approve human-reviewed risk scores.',
            ],
        ] as $slug => $details) {
            Permission::updateOrCreate(['slug' => $slug], [...$details, 'is_system' => true]);
        }

        $assignments = [
            'system-analyst' => ['risk-assessments.review'],
            'admin' => ['risk-assessments.approve'],
        ];

        foreach ($assignments as $roleSlug => $slugs) {
            $role = Role::where('slug', $roleSlug)->first();
            if (! $role) {
                continue;
            }
            $ids = Permission::whereIn('slug', $slugs)->pluck('id')->all();
            $role->permissions()->syncWithoutDetaching($ids);
        }
    }
}
