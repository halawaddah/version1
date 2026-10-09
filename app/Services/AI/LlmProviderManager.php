<?php

namespace App\Services\AI;

use App\Models\AiModelConfig;
use App\Services\AI\Contracts\LlmProviderInterface;
use App\Services\AI\Providers\GeminiProvider;
use App\Services\AI\Providers\OpenAiProvider;
use InvalidArgumentException;

class LlmProviderManager
{
    /**
     * Resolve the configured LLM provider.
     */
    public function resolve(
        AiModelConfig $config
    ): LlmProviderInterface {
        return match ($config->provider) {
            'openai' => app(OpenAiProvider::class),

            'gemini' => app(GeminiProvider::class),

            default => throw new InvalidArgumentException(
                "Unsupported LLM provider: {$config->provider}"
            ),
        };
    }
}
