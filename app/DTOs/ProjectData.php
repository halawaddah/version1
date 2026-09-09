<?php

namespace App\DTOs;

final readonly class ProjectData
{
    public function __construct(
        public string $externalId,
        public string $name,
        public ?string $slug = null,
        public ?string $description = null,
        public ?string $externalUrl = null,
    ) {}
}
