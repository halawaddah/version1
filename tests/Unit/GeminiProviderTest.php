<?php

namespace Tests\Unit;

use App\Models\AiModelConfig;
use App\Services\AI\Providers\GeminiProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class GeminiProviderTest extends TestCase
{
    private const ENDPOINT =
        'https://generativelanguage.test/v1beta/models/test-model:generateContent';

    public function test_successful_structured_response(): void
    {
        $expected = $this->validAssessment();

        Http::fake([
            self::ENDPOINT => Http::response(
                $this->geminiResponse(json_encode($expected))
            ),
        ]);

        $result = app(GeminiProvider::class)->analyze(
            $this->config(),
            'Analyze this user story.'
        );

        $this->assertSame($expected, $result);
        Http::assertSentCount(1);
    }

    public function test_request_contains_model_prompt_and_schema(): void
    {
        $this->fakeValidResponse();

        app(GeminiProvider::class)->analyze(
            $this->config(),
            'Test prompt'
        );

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->url() === self::ENDPOINT
                && $request->method() === 'POST'
                && data_get($data, 'contents.0.parts.0.text') === 'Test prompt'
                && data_get($data, 'generationConfig.responseMimeType') === 'application/json'
                && isset($data['generationConfig']['responseJsonSchema']['properties']['identified_risks'])
                && isset($data['generationConfig']['responseJsonSchema']['properties']['risk_dimensions'])
                && $request->hasHeader('x-goog-api-key', 'test-api-key');
        });
    }

    public function test_converts_provider_neutral_parameters(): void
    {
        $this->fakeValidResponse();

        $config = $this->config([
            'max_tokens' => 500,
            'top_p' => 0.7,
            'top_k' => 20,
            'candidate_count' => 1,
        ]);

        app(GeminiProvider::class)->analyze($config, 'Test prompt');

        Http::assertSent(function ($request) {
            $parameters = $request->data()['generationConfig'];

            return ($parameters['maxOutputTokens'] ?? null) === 500
                && ($parameters['topP'] ?? null) === 0.7
                && ($parameters['topK'] ?? null) === 20
                && ($parameters['candidateCount'] ?? null) === 1
                && ! array_key_exists('max_tokens', $parameters)
                && ! array_key_exists('top_p', $parameters)
                && ! array_key_exists('top_k', $parameters)
                && ! array_key_exists('candidate_count', $parameters);
        });
    }

    public function test_combines_text_parts(): void
    {
        $expected = $this->validAssessment();
        $json = json_encode($expected);
        $middle = intdiv(strlen($json), 2);

        Http::fake([
            self::ENDPOINT => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => substr($json, 0, $middle)],
                                ['text' => substr($json, $middle)],
                            ],
                        ],
                        'finishReason' => 'STOP',
                    ],
                ],
            ]),
        ]);

        $result = app(GeminiProvider::class)->analyze(
            $this->config(),
            'Test prompt'
        );

        $this->assertSame($expected, $result);
    }

    public function test_rejects_empty_response(): void
    {
        Http::fake([
            self::ENDPOINT => Http::response([
                'candidates' => [
                    ['finishReason' => 'MAX_TOKENS'],
                ],
            ]),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'The Gemini API returned an empty response'
        );

        app(GeminiProvider::class)->analyze(
            $this->config(),
            'Test prompt'
        );
    }

    public function test_rejects_invalid_json(): void
    {
        Http::fake([
            self::ENDPOINT => Http::response(
                $this->geminiResponse('{"identified_risks":')
            ),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'The Gemini API returned invalid JSON.'
        );

        app(GeminiProvider::class)->analyze(
            $this->config(),
            'Test prompt'
        );
    }

    public function test_rejects_http_error(): void
    {
        Http::fake([
            self::ENDPOINT => Http::response([
                'error' => ['message' => 'Invalid API key'],
            ], 401),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'Gemini API request failed with HTTP 401'
        );

        app(GeminiProvider::class)->analyze(
            $this->config(),
            'Test prompt'
        );
    }

    public function test_rejects_missing_api_key(): void
    {
        Http::fake();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'The Gemini API key is not configured.'
        );

        app(GeminiProvider::class)->analyze(
            $this->config(apiKey: ''),
            'Test prompt'
        );
    }

    public function test_rejects_missing_model(): void
    {
        Http::fake();

        $config = $this->config();
        $config->model = '';

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'The Gemini model is not configured.'
        );

        app(GeminiProvider::class)->analyze(
            $config,
            'Test prompt'
        );
    }

    public function test_rejects_max_tokens_even_with_valid_json(): void
    {
        $response = [
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            [
                                'text' => json_encode(
                                    $this->validAssessment()
                                ),
                            ],
                        ],
                    ],
                    'finishReason' => 'MAX_TOKENS',
                ],
            ],
        ];

        Http::fake([
            self::ENDPOINT => Http::response($response, 200),
        ]);

        $this->expectException(RuntimeException::class);

        app(GeminiProvider::class)->analyze(
            $this->config(),
            'Test prompt'
        );
    }

    public function test_retries_temporary_server_error_then_succeeds(): void
    {
        $expected = $this->validAssessment();

        Http::fake([
            self::ENDPOINT => Http::sequence()
                ->push([
                    'error' => [
                        'message' => 'Service temporarily unavailable',
                    ],
                ], 503)
                ->push(
                    $this->geminiResponse(json_encode($expected)),
                    200
                ),
        ]);

        $result = app(GeminiProvider::class)->analyze(
            $this->config(),
            'Test prompt'
        );

        $this->assertSame($expected, $result);
        Http::assertSentCount(2);
    }

    public function test_stops_after_three_failed_attempts(): void
    {
        Http::fake([
            self::ENDPOINT => Http::response([
                'error' => [
                    'message' => 'Service unavailable',
                ],
            ], 503),
        ]);

        try {
            app(GeminiProvider::class)->analyze(
                $this->config(),
                'Test prompt'
            );

            $this->fail('Expected an exception after three attempts.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString(
                'HTTP 503',
                $exception->getMessage()
            );
        }

        Http::assertSentCount(3);
    }

    public function test_does_not_retry_unauthorized_request(): void
    {
        Http::fake([
            self::ENDPOINT => Http::response([
                'error' => [
                    'message' => 'Invalid API key',
                ],
            ], 401),
        ]);

        try {
            app(GeminiProvider::class)->analyze(
                $this->config(),
                'Test prompt'
            );

            $this->fail('Expected an unauthorized request exception.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString(
                'HTTP 401',
                $exception->getMessage()
            );
        }

        Http::assertSentCount(1);
    }

    private function config(
        array $parameters = [],
        string $apiKey = 'test-api-key'
    ): AiModelConfig {
        return new AiModelConfig([
            'name' => 'Test Gemini',
            'provider' => 'gemini',
            'model' => 'test-model',
            'base_url' => 'https://generativelanguage.test/v1beta',
            'api_key' => $apiKey,
            'request_parameters' => $parameters,
            'is_active' => true,
        ]);
    }

    private function fakeValidResponse(): void
    {
        Http::fake([
            self::ENDPOINT => Http::response(
                $this->geminiResponse(
                    json_encode($this->validAssessment())
                )
            ),
        ]);
    }

    private function geminiResponse(string $text): array
    {
        return [
            'candidates' => [
                [
                    'content' => [
                        'parts' => [
                            ['text' => $text],
                        ],
                    ],
                    'finishReason' => 'STOP',
                ],
            ],
        ];
    }

    private function validAssessment(): array
    {
        $analysis = 'This dimension contains valid descriptive analysis for testing.';

        return [
            'identified_risks' => [],
            'risk_dimensions' => [
                'technical_complexity' => $analysis,
                'requirement_clarity' => $analysis,
                'dependency_risk' => $analysis,
                'security_risk' => $analysis,
                'performance_risk' => $analysis,
                'business_impact' => $analysis,
            ],
            'ai_explanation' =>
                'This is a valid assessment explanation for testing.',
        ];
    }
}
