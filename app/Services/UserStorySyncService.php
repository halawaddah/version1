<?php

namespace App\Services;

use App\DTOs\UserStoryData;
use App\Models\Integration;
use App\Models\Project;
use App\Models\UserStory;
use RuntimeException;

class UserStorySyncService
{
    public function sync(
        Integration $integration,
        UserStoryData $data
    ): UserStory {
        $project = Project::query()
            ->where('integration_id', $integration->id)
            ->where('external_id', $data->externalProjectId)
            ->first();

        if (! $project) {
            throw new RuntimeException(
                "Project with external ID [{$data->externalProjectId}] was not found."
            );
        }

        return UserStory::updateOrCreate(
            [
                'integration_id' => $integration->id,
                'external_id' => $data->externalId,
            ],
            [
                'project_id' => $project->id,
                'external_ref' => $data->externalRef,
                'subject' => $data->subject,
                'description' => $data->description,
                'status' => $data->status,
                'sprint' => $data->sprint,
                'external_url' => $data->externalUrl,
                'received_at' => now(),
            ]
        );
    }

    public function delete(
        Integration $integration,
        string $externalId
    ): bool {
        return UserStory::query()
            ->where('integration_id', $integration->id)
            ->where('external_id', $externalId)
            ->delete() > 0;
    }
}
