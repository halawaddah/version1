<?php

namespace App\Services\AI\Contracts;

use App\Models\AiModelConfig;

/** Structured JSON generation using the configured provider connection. */
interface StructuredOutputProviderInterface extends LlmProviderInterface
{
    public function generateStructured(
        AiModelConfig $config,
        string $prompt,
        array $schema,
        string $schemaName
    ): array;
}
