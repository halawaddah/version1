<?php

namespace App\DTOs;

final readonly class IntegrationSyncResult
{
    public function __construct(
        public int $projectsCount,
        public int $userStoriesCount,
    ) {}
}
