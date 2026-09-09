<?php

namespace App\Integrations\Taiga;

use App\DTOs\ProjectData;
use App\DTOs\UserStoryData;
use InvalidArgumentException;

class TaigaMapper
{
    public function mapProject(array $data): ProjectData
    {
        if (! isset($data['id'])) {
            throw new InvalidArgumentException(
                'Taiga project payload is missing the project ID.'
            );
        }

        return new ProjectData(
            externalId: (string) $data['id'],
            name: $data['name'] ?? 'Untitled Project',
            slug: $data['slug'] ?? null,
            description: $data['description'] ?? null,
            externalUrl: $data['permalink'] ?? null,
        );
    }

    public function mapUserStory(array $data): UserStoryData
    {
        if (! isset($data['id'])) {
            throw new InvalidArgumentException(
                'Taiga user story payload is missing the user story ID.'
            );
        }

        $projectId = $this->extractProjectId($data);

        if ($projectId === null) {
            throw new InvalidArgumentException(
                'Taiga user story payload is missing the project ID.'
            );
        }

        return new UserStoryData(
            externalId: (string) $data['id'],
            externalProjectId: (string) $projectId,
            subject: $data['subject'] ?? 'Untitled User Story',
            externalRef: isset($data['ref'])
                ? (string) $data['ref']
                : null,
            description: $data['description'] ?? null,
            status: $this->extractStatus($data),
            sprint: $this->extractSprint($data),
            externalUrl: $data['permalink'] ?? null,
        );
    }

    private function extractProjectId(array $data): int|string|null
    {
        $project = $data['project'] ?? null;

        if (is_array($project)) {
            return $project['id'] ?? null;
        }

        return $project;
    }

    private function extractStatus(array $data): ?string
    {
        if (isset($data['status']['name'])) {
            return $data['status']['name'];
        }

        if (isset($data['status_extra_info']['name'])) {
            return $data['status_extra_info']['name'];
        }

        return null;
    }

    private function extractSprint(array $data): ?string
    {
        if (! empty($data['milestone_name'])) {
            return (string) $data['milestone_name'];
        }

        return null;
    }
}
