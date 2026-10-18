<?php

namespace Tests\Unit;

use App\Models\AiModelConfig;
use App\Services\AI\LlmProviderManager;
use App\Services\AI\Providers\GeminiProvider;
use App\Services\AI\Providers\OpenAiProvider;
use InvalidArgumentException;
use Tests\TestCase;

class LlmProviderManagerTest extends TestCase
{
    private LlmProviderManager $manager;

    protected function setUp(): void
    {
        parent::setUp();

        $this->manager = new LlmProviderManager();
    }

    public function test_it_resolves_openai_provider(): void
    {
        $config = new AiModelConfig([
            'provider' => 'openai',
            'model' => 'test-openai-model',
        ]);

        $provider = $this->manager->resolve($config);

        $this->assertInstanceOf(
            OpenAiProvider::class,
            $provider
        );
    }

    public function test_it_resolves_gemini_provider(): void
    {
        $config = new AiModelConfig([
            'provider' => 'gemini',
            'model' => 'test-gemini-model',
        ]);

        $provider = $this->manager->resolve($config);

        $this->assertInstanceOf(
            GeminiProvider::class,
            $provider
        );
    }

    public function test_it_rejects_unsupported_provider(): void
    {
        $config = new AiModelConfig([
            'provider' => 'unsupported-provider',
            'model' => 'unknown-model',
        ]);

        $this->expectException(
            InvalidArgumentException::class
        );

        $this->expectExceptionMessage(
            'Unsupported LLM provider: unsupported-provider'
        );

        $this->manager->resolve($config);
    }
}
