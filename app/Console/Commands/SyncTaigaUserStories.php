<?php

namespace App\Console\Commands;

use App\Integrations\Taiga\TaigaApiClient;
use App\Integrations\Taiga\TaigaMapper;
use App\Models\Integration;
use App\Services\UserStorySyncService;
use Illuminate\Console\Command;
use Throwable;

class SyncTaigaUserStories extends Command
{
    protected $signature = 'taiga:sync-user-stories';

    protected $description = 'Synchronize user stories from active Taiga integrations';

    public function handle(
        TaigaApiClient $client,
        TaigaMapper $mapper,
        UserStorySyncService $syncService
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
        UserStorySyncService $syncService
    ): void {
        $this->info(
            "Synchronizing user stories from [{$integration->name}]..."
        );

        $stories = $client->userStories($integration);

        foreach ($stories as $payload) {
            $details = $client->userStory(
                $integration,
                (int) $payload['id']
            );

            $storyData = $mapper->mapUserStory($details);

            $syncService->sync(
                $integration,
                $storyData
            );
        }

        $integration->update([
            'last_synced_at' => now(),
        ]);

        $this->info(
            count($stories).' user stories synchronized successfully.'
        );
    }
}
