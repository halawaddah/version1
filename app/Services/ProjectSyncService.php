<?php

namespace App\Services;

use App\DTOs\ProjectData;
use App\Models\Integration;
use App\Models\Project;

class ProjectSyncService
{
    public function sync(
        Integration $integration,
        ProjectData $data
    ): Project {
        return Project::updateOrCreate(
            [
                'integration_id' => $integration->id,
                'external_id' => $data->externalId,
            ],
            [
                'name' => $data->name,
                'slug' => $data->slug,
                'description' => $data->description,
                'external_url' => $data->externalUrl,
                'received_at' => now(),
            ]
        );
    }
}
