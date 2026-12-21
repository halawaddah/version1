<?php

namespace App\Services\AI\Providers;

use App\Models\AiModelConfig;
use App\Services\AI\Contracts\StructuredOutputProviderInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use JsonException;
use RuntimeException;

class GeminiProvider implements StructuredOutputProviderInterface
{
    /**
     * Analyze a User Story using the Gemini API.
     */
    public function analyze(AiModelConfig $config, string $prompt): array
    {
        return $this->generateStructured(
            $config,
            $prompt,
            $this->riskAssessmentSchema(),
            'user_story_risk_assessment'
        );
    }

    public function generateStructured(
        AiModelConfig $config,
        string $prompt,
        array $schema,
        string $schemaName
    ): array
    {
        if (blank($config->api_key)) {
            throw new RuntimeException(
                'The Gemini API key is not configured.'
            );
        }

        if (blank($config->model)) {
            throw new RuntimeException(
                'The Gemini model is not configured.'
            );
        }

        $parameters = $config->request_parameters ?? [];

        /*
        |--------------------------------------------------------------------------
        | HTTP timeout
        |--------------------------------------------------------------------------
        */

        $timeout = (int) ($parameters['timeout'] ?? 60);

        unset($parameters['timeout']);

        /*
        |--------------------------------------------------------------------------
        | Normalize provider-neutral parameters
        |--------------------------------------------------------------------------
        */

        if (isset($parameters['max_tokens'])) {
            $parameters['maxOutputTokens'] =
                $parameters['max_tokens'];

            unset($parameters['max_tokens']);
        }

        if (isset($parameters['max_output_tokens'])) {
            $parameters['maxOutputTokens'] =
                $parameters['max_output_tokens'];

            unset($parameters['max_output_tokens']);
        }

        if (isset($parameters['top_p'])) {
            $parameters['topP'] =
                $parameters['top_p'];

            unset($parameters['top_p']);
        }

        if (isset($parameters['top_k'])) {
            $parameters['topK'] =
                $parameters['top_k'];

            unset($parameters['top_k']);
        }

        if (isset($parameters['candidate_count'])) {
            $parameters['candidateCount'] =
                $parameters['candidate_count'];

            unset($parameters['candidate_count']);
        }

        /*
        |--------------------------------------------------------------------------
        | Base URL
        |--------------------------------------------------------------------------
        */

        $baseUrl = rtrim(
            $config->base_url
                ?: 'https://generativelanguage.googleapis.com/v1beta',
            '/'
        );

        $model = trim($config->model);

        /*
        |--------------------------------------------------------------------------
        | Request payload
        |--------------------------------------------------------------------------
        */

        $payload = [
            'systemInstruction' => [
                'parts' => [[
                    'text' => $schemaName === 'user_story_risk_assessment'
                        ? 'Analyze risks using only evidence from the supplied User Story. '
                            .'For each identified risk, estimate probability and impact on a 1–5 scale only when supported by evidence; '
                            .'otherwise return null for both. Give scoring_evidence when scores are present. '
                            .'Do not invent architecture or implementation details. '
                            .'Preserve the six descriptive risk dimensions and the existing response format.'
                        : 'Follow the supplied instructions. Return only valid structured JSON matching the response schema. '
                            .'Do not invent requirements, implementation details or evidence.',
                ]],
            ],

            /*
            |--------------------------------------------------------------------------
            | User prompt
            |--------------------------------------------------------------------------
            */

            'contents' => [
                [
                    'role' => 'user',

                    'parts' => [
                        [
                            'text' => $prompt,
                        ],
                    ],
                ],
            ],

            /*
            |--------------------------------------------------------------------------
            | Structured JSON output
            |--------------------------------------------------------------------------
            */

            'generationConfig' => array_merge(
                $parameters,
                [
                    'responseMimeType' => 'application/json',

                    'responseJsonSchema' => $schema,
                ]
            ),
        ];

        /*
        |--------------------------------------------------------------------------
        | HTTP request
        |--------------------------------------------------------------------------
        */

        $request = $this->buildHttpRequest(
            $config,
            $timeout
        );

        $response = $request->post(
            "{$baseUrl}/models/{$model}:generateContent",
            $payload
        );

        /*
        |--------------------------------------------------------------------------
        | API errors
        |--------------------------------------------------------------------------
        */

        if ($response->failed()) {
            $message = $response->json('error.message');

            throw new RuntimeException(
                sprintf(
                    'Gemini API request failed with HTTP %d%s',
                    $response->status(),
                    filled($message)
                        ? ': '.$message
                        : '.'
                )
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Extract JSON response
        |--------------------------------------------------------------------------
        */

        $outputText = $this->extractOutputText(
            $response->json()
        );

        if (blank($outputText)) {
            $finishReason = $response->json(
                'candidates.0.finishReason'
            );

            throw new RuntimeException(
                'The Gemini API returned an empty response'
                .(
                    filled($finishReason)
                        ? " (finish reason: {$finishReason})."
                        : '.'
                )
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Validate Gemini Finish Reason
        |--------------------------------------------------------------------------
        |
        | A non-normal finish must not be accepted, even if the returned text
        | happens to be syntactically valid JSON.
        |
        */

        $finishReason = $response->json('candidates.0.finishReason');

        if (filled($finishReason) && $finishReason !== 'STOP') {
            throw new RuntimeException(
                "Gemini API response did not complete normally (finish reason: {$finishReason})."
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Decode structured JSON
        |--------------------------------------------------------------------------
        */

        try {
            $result = json_decode(
                $outputText,
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (JsonException $exception) {
            throw new RuntimeException(
                'The Gemini API returned invalid JSON.',
                previous: $exception
            );
        }

        if (! is_array($result)) {
            throw new RuntimeException(
                'The Gemini response is not a valid structured assessment.'
            );
        }

        return $result;
    }

    /**
     * Build the secure Laravel HTTP client.
     */
    private function buildHttpRequest(
        AiModelConfig $config,
        int $timeout
    ): PendingRequest {
        $request = Http::withHeaders([
            'x-goog-api-key' => $config->api_key,
        ])
            ->acceptJson()
            ->asJson()
            ->timeout($timeout)
            ->retry(
                3,
                fn (int $attempt) => 200 * (2 ** ($attempt - 1)),
                function ($exception): bool {
                    if ($exception instanceof ConnectionException) {
                        return true;
                    }

                    if ($exception instanceof RequestException) {
                        return in_array(
                            $exception->response->status(),
                            [429, 500, 502, 503, 504],
                            true
                        );
                    }

                    return false;
                },
                throw: false
            );

        /*
        |--------------------------------------------------------------------------
        | SSL CA certificate
        |--------------------------------------------------------------------------
        */

        $caFile = ini_get('curl.cainfo');

        if (blank($caFile)) {
            $caFile = ini_get('openssl.cafile');
        }

        if (
            is_string($caFile)
            && filled($caFile)
            && is_file($caFile)
        ) {
            $request = $request->withOptions([
                'verify' => $caFile,
            ]);
        }

        return $request;
    }

    /**
     * Sprint 2 structured output schema.
     */
    private function riskAssessmentSchema(): array
    {
        return [
            'type' => 'object',

            'properties' => [
                'identified_risks' => [
                    'type' => 'array',

                    'items' => [
                        'type' => 'object',

                        'properties' => [
                            'type' => [
                                'type' => 'string',
                            ],

                            'description' => [
                                'type' => 'string',
                            ],

                            'technical_details' => [
                                'type' => [
                                    'string',
                                    'null',
                                ],
                            ],

                            'probability' => ['type' => ['integer', 'null']],
                            'impact' => ['type' => ['integer', 'null']],
                            'scoring_evidence' => ['type' => ['string', 'null']],
                        ],

                        'required' => [
                            'type',
                            'description',
                            'technical_details',
                            'probability',
                            'impact',
                            'scoring_evidence',
                        ],

                        'additionalProperties' => false,
                    ],
                ],

                'risk_dimensions' => [
                    'type' => 'object',

                    'properties' => [
                        'technical_complexity' => [
                            'type' => 'string',
                        ],

                        'requirement_clarity' => [
                            'type' => 'string',
                        ],

                        'dependency_risk' => [
                            'type' => 'string',
                        ],

                        'security_risk' => [
                            'type' => 'string',
                        ],

                        'performance_risk' => [
                            'type' => 'string',
                        ],

                        'business_impact' => [
                            'type' => 'string',
                        ],
                    ],

                    'required' => [
                        'technical_complexity',
                        'requirement_clarity',
                        'dependency_risk',
                        'security_risk',
                        'performance_risk',
                        'business_impact',
                    ],

                    'additionalProperties' => false,
                ],

                'ai_explanation' => [
                    'type' => 'string',
                ],
            ],

            'required' => [
                'identified_risks',
                'risk_dimensions',
                'ai_explanation',
            ],

            'additionalProperties' => false,
        ];
    }

    /**
     * Extract generated text from Gemini response.
     */
    private function extractOutputText(
        array $response
    ): ?string {
        $parts = data_get(
            $response,
            'candidates.0.content.parts',
            []
        );

        if (! is_array($parts)) {
            return null;
        }

        $texts = [];

        foreach ($parts as $part) {
            if (
                isset($part['text'])
                && is_string($part['text'])
            ) {
                $texts[] = $part['text'];
            }
        }

        if ($texts === []) {
            return null;
        }

        return implode('', $texts);
    }
}
