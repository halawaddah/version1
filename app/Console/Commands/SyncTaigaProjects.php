<?php

namespace App\Console\Commands;

use App\Integrations\Taiga\TaigaApiClient;
use App\Integrations\Taiga\TaigaMapper;
use App\Models\Integration;
use App\Services\ProjectSyncService;
use Illuminate\Console\Command;
use Throwable;

class SyncTaigaProjects extends Command
{
    protected $signature = 'taiga:sync-projects';

    protected $description = 'Synchronize projects from active Taiga integrations';

    public function handle(
        TaigaApiClient $client,
        TaigaMapper $mapper,
        ProjectSyncService $syncService
    ): int {
        $integrations = Integration::query()
            ->where('provider', 'taiga')
            ->where('is_active', true)
            ->get();

        if ($integrations->isEmpty()) {
            $this->warn('No active Taiga integrations were found.');

            return self::SUCCESS;
        }

        foreach ($integrations as $integration) {
            try {
                $this->syncIntegration(
                    $integration,
                    $client,
                    $mapper,
                    $syncService
                );
            } catch (Throwable $exception) {
                report($exception);

                $this->error(
                    "Failed to synchronize [{$integration->name}]: "
                    .$exception->getMessage()
                );

                return self::FAILURE;
            }
        }

        return self::SUCCESS;
    }

    private function syncIntegration(
        Integration $integration,
        TaigaApiClient $client,
        TaigaMapper $mapper,
        ProjectSyncService $syncService
    ): void {
        $this->info(
            "Synchronizing projects from [{$integration->name}]..."
        );

        $projects = $client->projects($integration);

        foreach ($projects as $payload) {
            $projectData = $mapper->mapProject($payload);

            $syncService->sync(
                $integration,
                $projectData
            );
        }

        $integration->update([
            'last_synced_at' => now(),
        ]);

        $this->info(
            count($projects).' projects synchronized successfully.'
        );
    }
}
