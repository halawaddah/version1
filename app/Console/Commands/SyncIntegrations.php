<?php

namespace App\Console\Commands;

use App\Models\Integration;
use App\Services\IntegrationSyncService;
use Illuminate\Console\Command;
use Throwable;

class SyncIntegrations extends Command
{
    protected $signature = 'integrations:sync
                            {--provider= : Sync only a specific provider}
                            {--integration= : Sync only a specific integration ID}';

    protected $description = 'Synchronize all active Agile platform integrations';

    public function handle(
        IntegrationSyncService $syncService
    ): int {
        $query = Integration::query()
            ->where('is_active', true);

        if ($provider = $this->option('provider')) {
            $query->where('provider', $provider);
        }

        if ($integrationId = $this->option('integration')) {
            $query->whereKey($integrationId);
        }

        $integrations = $query->get();

        if ($integrations->isEmpty()) {
            $this->warn('No active integrations were found.');

            return self::SUCCESS;
        }

        $hasFailure = false;

        foreach ($integrations as $integration) {
            $this->info(
                "Synchronizing [{$integration->name}] "
                ."({$integration->provider})..."
            );

            try {
                $result = $syncService->sync($integration);

                $this->info(
                    "Projects: {$result->projectsCount} | "
                    ."User Stories: {$result->userStoriesCount}"
                );
            } catch (Throwable $exception) {
                report($exception);

                $hasFailure = true;

                $this->error(
                    "Failed [{$integration->name}]: "
                    .$exception->getMessage()
                );
            }
        }

        return $hasFailure
            ? self::FAILURE
            : self::SUCCESS;
    }
}
