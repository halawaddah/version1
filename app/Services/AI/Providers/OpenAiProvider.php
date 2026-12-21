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

class OpenAiProvider implements StructuredOutputProviderInterface
{
    /**
     * Send a prompt to OpenAI and return
     * a structured risk assessment response.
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
                'The OpenAI API key is not configured.'
            );
        }

        $parameters = $config->request_parameters ?? [];

        /*
        |--------------------------------------------------------------------------
        | HTTP Client Timeout
        |--------------------------------------------------------------------------
        |
        | Timeout is handled by Laravel's HTTP client and must not be sent
        | inside the OpenAI request payload.
        |
        */

        $timeout = (int) ($parameters['timeout'] ?? 60);

        unset($parameters['timeout']);

        /*
        |--------------------------------------------------------------------------
        | Normalize Responses API Parameters
        |--------------------------------------------------------------------------
        */

        if (
            isset($parameters['max_tokens'])
            && ! isset($parameters['max_output_tokens'])
        ) {
            $parameters['max_output_tokens'] =
                $parameters['max_tokens'];

            unset($parameters['max_tokens']);
        }

        /*
        |--------------------------------------------------------------------------
        | OpenAI Base URL
        |--------------------------------------------------------------------------
        */

        $baseUrl = rtrim(
            $config->base_url ?: 'https://api.openai.com/v1',
            '/'
        );

        /*
        |--------------------------------------------------------------------------
        | Structured Sprint 2 Payload
        |--------------------------------------------------------------------------
        */

        $payload = array_merge(
            $parameters,
            [
                'model' => $config->model,

                'input' => $prompt,

                'text' => [
                    'format' => [
                        'type' => 'json_schema',
                        'name' => $schemaName,
                        'strict' => true,
                        'schema' => $schema,
                    ],
                ],
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Build Secure HTTP Request
        |--------------------------------------------------------------------------
        |
        | Explicitly provide the CA bundle to Guzzle.
        |
        | This keeps SSL certificate verification ENABLED and avoids using
        | Http::withoutVerifying(), which would be insecure.
        |
        */

        $request = $this->buildHttpRequest(
            $config,
            $timeout
        );

        /*
        |--------------------------------------------------------------------------
        | Send Request
        |--------------------------------------------------------------------------
        */

        $response = $request->post(
            "{$baseUrl}/responses",
            $payload
        );

        /*
        |--------------------------------------------------------------------------
        | Handle OpenAI Errors
        |--------------------------------------------------------------------------
        */

        if ($response->failed()) {
            $message = $response->json('error.message');

            throw new RuntimeException(
                sprintf(
                    'OpenAI API request failed with HTTP %d%s',
                    $response->status(),
                    filled($message)
                        ? ': '.$message
                        : '.'
                )
            );
        }

        if ($response->json('status') === 'incomplete') {
            throw new RuntimeException(
                'OpenAI API response is incomplete.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Extract Structured Output
        |--------------------------------------------------------------------------
        */

        $outputText = $this->extractOutputText(
            $response->json()
        );

        if (blank($outputText)) {
            throw new RuntimeException(
                'The OpenAI API returned an empty response.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Decode JSON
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
                'The OpenAI API returned invalid JSON.',
                previous: $exception
            );
        }

        if (! is_array($result)) {
            throw new RuntimeException(
                'The OpenAI response is not a valid structured assessment.'
            );
        }

        return $result;
    }

    /**
     * Build a secure Laravel HTTP client.
     */
    private function buildHttpRequest(
        AiModelConfig $config,
        int $timeout
    ): PendingRequest {
        $request = Http::withToken($config->api_key)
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
        | CA Certificate Bundle
        |--------------------------------------------------------------------------
        |
        | Prefer curl.cainfo, then openssl.cafile.
        |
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
     * Structured JSON schema for Sprint 2.
     *
     * Sprint 3 includes nullable probability and impact per finding.
     * Score and severity are calculated locally, never by the LLM.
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
     * Extract generated text from a Responses API response.
     */
    private function extractOutputText(array $response): ?string
    {
        /*
        |--------------------------------------------------------------------------
        | Direct output_text
        |--------------------------------------------------------------------------
        */

        if (
            isset($response['output_text'])
            && is_string($response['output_text'])
        ) {
            return $response['output_text'];
        }

        /*
        |--------------------------------------------------------------------------
        | Responses API output structure
        |--------------------------------------------------------------------------
        */

        foreach ($response['output'] ?? [] as $output) {
            foreach ($output['content'] ?? [] as $content) {
                if (
                    ($content['type'] ?? null) === 'output_text'
                    && isset($content['text'])
                    && is_string($content['text'])
                ) {
                    return $content['text'];
                }
            }
        }

        return null;
    }
}
