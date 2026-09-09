<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Administrator',
                'slug' => 'admin',
                'description' => 'Full access to system administration and configuration.',
            ],
            [
                'name' => 'System Analyst',
                'slug' => 'system-analyst',
                'description' => 'Manages Agile platform integration, projects, user stories, and analysis-related operations.',
            ],
            [
                'name' => 'Scrum Master',
                'slug' => 'scrum-master',
                'description' => 'Manages Scrum activities, risks, and mitigation workflow.',
            ],
            [
                'name' => 'Product Owner',
                'slug' => 'product-owner',
                'description' => 'Reviews product-related risks and business impact.',
            ],
            [
                'name' => 'Developer',
                'slug' => 'developer',
                'description' => 'Reviews assigned risks and updates mitigation status.',
            ],
            [
                'name' => 'User',
                'slug' => 'user',
                'description' => 'Standard system user with basic access.',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['slug' => $role['slug']],
                $role
            );
        }
    }
}
