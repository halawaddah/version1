<?php

namespace App\Services;

use App\DTOs\IntegrationSyncResult;
use App\Models\Integration;
use Illuminate\Support\Facades\DB;

class IntegrationSyncService
{
    public function __construct(
        private readonly ProviderManager $providerManager,
        private readonly ProjectSyncService $projectSyncService,
        private readonly UserStorySyncService $userStorySyncService,
    ) {}

    public function sync(Integration $integration): IntegrationSyncResult
    {
        $provider = $this->providerManager->for($integration);

        /*
         * Fetch external data before opening the database transaction.
         * We should not keep a database transaction open while waiting
         * for an external API response.
         */
        $projects = $provider->projects($integration);
        $userStories = $provider->userStories($integration);

        return DB::transaction(function () use (
            $integration,
            $projects,
            $userStories
        ): IntegrationSyncResult {
            foreach ($projects as $projectData) {
                $this->projectSyncService->sync(
                    $integration,
                    $projectData
                );
            }

            foreach ($userStories as $userStoryData) {
                $this->userStorySyncService->sync(
                    $integration,
                    $userStoryData
                );
            }

            $integration->update([
                'last_synced_at' => now(),
            ]);

            return new IntegrationSyncResult(
                projectsCount: count($projects),
                userStoriesCount: count($userStories),
            );
        });
    }
}
