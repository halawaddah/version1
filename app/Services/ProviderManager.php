<?php

namespace App\Services;

use App\Contracts\AgileProviderInterface;
use App\Integrations\Taiga\TaigaProvider;
use App\Models\Integration;
use InvalidArgumentException;

class ProviderManager
{
    public function __construct(
        private readonly TaigaProvider $taigaProvider,
    ) {}

    public function for(Integration $integration): AgileProviderInterface
    {
        return match ($integration->provider) {
            'taiga' => $this->taigaProvider,

            default => throw new InvalidArgumentException(
                "Unsupported integration provider [{$integration->provider}]."
            ),
        };
    }
}
