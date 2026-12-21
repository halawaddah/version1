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

        // Find an existing User Story, including soft-deleted records.
        // This preserves its ID and previously stored risk assessments.
        $story = UserStory::withTrashed()->firstOrNew([
            'integration_id' => $integration->id,
            'external_id' => $data->externalId,
        ]);

        // Update the User Story with the latest Taiga data.
        $story->fill([
            'project_id' => $project->id,
            'external_ref' => $data->externalRef,
            'subject' => $data->subject,
            'description' => $data->description,
            'status' => $data->status,
            'sprint' => $data->sprint,
            'external_url' => $data->externalUrl,
            'received_at' => now(),
        ]);

        // Restore the User Story if it was previously soft-deleted.
        $story->deleted_at = null;

        $story->save();

        return $story;
    }

    public function delete(
        Integration $integration,
        string $externalId
    ): bool {
        // Soft delete the User Story without removing its assessments.
        return UserStory::query()
            ->where('integration_id', $integration->id)
            ->where('external_id', $externalId)
            ->delete() > 0;
    }
}
