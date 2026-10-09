<?php

namespace App\Services\AI\Contracts;

use App\Models\AiModelConfig;

interface LlmProviderInterface
{
    /**
     * Send a prompt to the configured LLM provider
     * and return the structured response as an array.
     */
    public function analyze(
        AiModelConfig $config,
        string $prompt
    ): array;
}
