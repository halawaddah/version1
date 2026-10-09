<?php

namespace App\Integrations\Taiga;

use App\Models\Integration;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TaigaApiClient
{
    public function projects(Integration $integration): array
    {
        return $this->get(
            $integration,
            '/api/v1/projects'
        );
    }

    public function userStories(Integration $integration): array
    {
        return $this->get(
            $integration,
            '/api/v1/userstories'
        );
    }

    public function userStory(Integration $integration, int $id): array
    {
        return $this->get(
            $integration,
            '/api/v1/userstories/'.$id
        );
    }

    private function get(
        Integration $integration,
        string $endpoint
    ): array {
        if (! $integration->base_url) {
            throw new RuntimeException(
                "Integration [{$integration->id}] has no base URL."
            );
        }

        $url = rtrim($integration->base_url, '/').$endpoint;

        return Http::acceptJson()
            ->withHeaders([
                'x-disable-pagination' => 'True',
            ])
            ->get($url)
            ->throw()
            ->json();
    }
}
