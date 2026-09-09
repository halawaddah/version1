<?php

namespace App\DTOs;

final readonly class UserStoryData
{
    public function __construct(
        public string $externalId,
        public string $externalProjectId,
        public string $subject,
        public ?string $externalRef = null,
        public ?string $description = null,
        public ?string $status = null,
        public ?string $sprint = null,
        public ?string $externalUrl = null,
    ) {}
}
