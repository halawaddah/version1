<?php

namespace App\Console\Commands;

use App\Models\Integration;
use App\Models\Project;
use App\Models\UserStory;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class LinkLegacyTaigaIntegration extends Command
{
    protected $signature = 'integration:link-taiga';

    protected $description = 'Create the Taiga integration and link existing Taiga data to it';

    public function handle(): int
    {
        DB::transaction(function (): void {
            $integration = Integration::updateOrCreate(
                [
                    'provider' => 'taiga',
                    'base_url' => config('services.taiga.api_url'),
                ],
                [
                    'name' => 'Local Taiga',
                    'is_active' => true,
                ]
            );

            $projectsUpdated = Project::whereNull('integration_id')
                ->whereNotNull('taiga_project_id')
                ->update([
                    'integration_id' => $integration->id,
                ]);

            $storiesUpdated = UserStory::whereNull('integration_id')
                ->whereNotNull('taiga_user_story_id')
                ->update([
                    'integration_id' => $integration->id,
                ]);

            $this->info("Integration ID: {$integration->id}");
            $this->info("Projects linked: {$projectsUpdated}");
            $this->info("User Stories linked: {$storiesUpdated}");
        });

        $this->info('Taiga integration linked successfully.');

        return self::SUCCESS;
    }
}
