<?php

namespace App\Services\AI;

use App\Models\AiModelConfig;

class LlmAnalysisService
{
    public function __construct(
        private readonly LlmProviderManager $providerManager,
        private readonly LlmResponseValidator $responseValidator,
    ) {}

    /**
     * Send the prompt to the configured LLM provider
     * and validate the structured response.
     */
    public function analyze(
        AiModelConfig $config,
        string $prompt
    ): array {
        $provider = $this->providerManager->resolve($config);

        $response = $provider->analyze(
            $config,
            $prompt
        );

        return $this->responseValidator->validate(
            $response
        );
    }
}
