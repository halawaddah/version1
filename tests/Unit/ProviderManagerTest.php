<?php

namespace Tests\Unit;

use App\Integrations\Taiga\TaigaApiClient;
use App\Integrations\Taiga\TaigaMapper;
use App\Integrations\Taiga\TaigaProvider;
use App\Models\Integration;
use App\Services\ProviderManager;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class ProviderManagerTest extends TestCase
{
    public function test_it_resolves_taiga_provider(): void
    {
        $taigaProvider = new TaigaProvider(
            new TaigaApiClient,
            new TaigaMapper
        );

        $manager = new ProviderManager(
            $taigaProvider
        );

        $integration = new Integration([
            'provider' => 'taiga',
        ]);

        $provider = $manager->for($integration);

        $this->assertInstanceOf(
            TaigaProvider::class,
            $provider
        );

        $this->assertSame(
            'taiga',
            $provider->name()
        );
    }

    public function test_it_rejects_unsupported_provider(): void
    {
        $taigaProvider = new TaigaProvider(
            new TaigaApiClient,
            new TaigaMapper
        );

        $manager = new ProviderManager(
            $taigaProvider
        );

        $integration = new Integration([
            'provider' => 'unknown',
        ]);

        $this->expectException(
            InvalidArgumentException::class
        );

        $manager->for($integration);
    }
}
