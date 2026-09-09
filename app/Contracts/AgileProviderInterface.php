<?php

namespace App\Contracts;

use App\DTOs\ProjectData;
use App\DTOs\UserStoryData;
use App\Models\Integration;

interface AgileProviderInterface
{
    /**
     * @return array<ProjectData>
     */
    public function projects(Integration $integration): array;

    /**
     * @return array<UserStoryData>
     */
    public function userStories(Integration $integration): array;

    public function name(): string;
}
