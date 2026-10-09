<?php

namespace App\Integrations\Taiga;

use App\Contracts\AgileProviderInterface;
use App\DTOs\ProjectData;
use App\DTOs\UserStoryData;
use App\Models\Integration;

class TaigaProvider implements AgileProviderInterface
{
    public function __construct(
        private readonly TaigaApiClient $client,
        private readonly TaigaMapper $mapper,
    ) {}

    public function name(): string
    {
        return 'taiga';
    }

    /**
     * @return array<ProjectData>
     */
    public function projects(Integration $integration): array
    {
        $payloads = $this->client->projects($integration);

        return array_map(
            fn (array $payload): ProjectData => $this->mapper->mapProject($payload),
            $payloads
        );
    }

    /**
     * @return array<UserStoryData>
     */
    public function userStories(Integration $integration): array
    {
        $payloads = $this->client->userStories($integration);
        $stories = [];

        foreach ($payloads as $payload) {
            $details = $this->client->userStory(
                $integration,
                (int) $payload['id']
            );

            $stories[] = $this->mapper->mapUserStory($details);
        }

        return $stories;
    }
}
