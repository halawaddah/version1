<?php

namespace Tests\Unit;

use App\Models\AiModelConfig;
use App\Services\AI\Providers\OpenAiProvider;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use Tests\TestCase;

class OpenAiProviderTest extends TestCase
{
    private const ENDPOINT = 'https://api.openai.test/v1/responses';

    public function test_successful_structured_response(): void
    {
        $expected = $this->validAssessment();

        Http::fake([
            self::ENDPOINT => Http::response([
                'status' => 'completed',
                'output_text' => json_encode($expected),
            ], 200),
        ]);

        $result = app(OpenAiProvider::class)->analyze(
            $this->config(),
            'Analyze this user story.'
        );

        $this->assertSame($expected, $result);

        Http::assertSentCount(1);
    }

    public function test_extracts_nested_output_text(): void
    {
        $expected = $this->validAssessment();

        Http::fake([
            self::ENDPOINT => Http::response([
                'status' => 'completed',
                'output' => [
                    [
                        'type' => 'message',
                        'content' => [
                            [
                                'type' => 'output_text',
                                'text' => json_encode($expected),
                            ],
                        ],
                    ],
                ],
            ], 200),
        ]);

        $result = app(OpenAiProvider::class)->analyze(
            $this->config(),
            'Analyze this user story.'
        );

        $this->assertSame($expected, $result);
    }

    public function test_request_uses_selected_model_and_strict_json_schema(): void
    {
        Http::fake([
            self::ENDPOINT => Http::response([
                'status' => 'completed',
                'output_text' => json_encode($this->validAssessment()),
            ], 200),
        ]);

        app(OpenAiProvider::class)->analyze(
            $this->config(),
            'Test prompt'
        );

        Http::assertSent(function ($request) {
            $data = $request->data();

            return $request->url() === self::ENDPOINT
                && $request->method() === 'POST'
                && $data['model'] === 'test-model'
                && $data['input'] === 'Test prompt'
                && $data['text']['format']['type'] === 'json_schema'
                && $data['text']['format']['strict'] === true
                && $data['text']['format']['name'] === 'user_story_risk_assessment'
                && isset($data['text']['format']['schema']['properties']['identified_risks'])
                && isset($data['text']['format']['schema']['properties']['risk_dimensions']);
        });
    }

    public function test_converts_max_tokens_parameter(): void
    {
        Http::fake([
            self::ENDPOINT => Http::response([
                'status' => 'completed',
                'output_text' => json_encode($this->validAssessment()),
            ], 200),
        ]);

        $config = $this->config([
            'max_tokens' => 500,
        ]);

        app(OpenAiProvider::class)->analyze(
            $config,
            'Test prompt'
        );

        Http::assertSent(function ($request) {
            $data = $request->data();

            return ($data['max_output_tokens'] ?? null) === 500
                && ! array_key_exists('max_tokens', $data);
        });
    }

    public function test_rejects_incomplete_response(): void
    {
        Http::fake([
            self::ENDPOINT => Http::response([
                'status' => 'incomplete',
                'incomplete_details' => [
                    'reason' => 'max_output_tokens',
                ],
                'output_text' => json_encode($this->validAssessment()),
            ], 200),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'OpenAI API response is incomplete.'
        );

        app(OpenAiProvider::class)->analyze(
            $this->config(),
            'Test prompt'
        );
    }

    public function test_rejects_empty_response(): void
    {
        Http::fake([
            self::ENDPOINT => Http::response([
                'status' => 'completed',
                'output' => [],
            ], 200),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'The OpenAI API returned an empty response.'
        );

        app(OpenAiProvider::class)->analyze(
            $this->config(),
            'Test prompt'
        );
    }

    public function test_rejects_malformed_json(): void
    {
        Http::fake([
            self::ENDPOINT => Http::response([
                'status' => 'completed',
                'output_text' => '{"identified_risks":',
            ], 200),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'The OpenAI API returned invalid JSON.'
        );

        app(OpenAiProvider::class)->analyze(
            $this->config(),
            'Test prompt'
        );
    }

    public function test_rejects_http_error(): void
    {
        Http::fake([
            self::ENDPOINT => Http::response([
                'error' => [
                    'message' => 'Invalid request',
                ],
            ], 400),
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'OpenAI API request failed with HTTP 400'
        );

        app(OpenAiProvider::class)->analyze(
            $this->config(),
            'Test prompt'
        );
    }

    public function test_rejects_missing_api_key(): void
    {
        Http::fake();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage(
            'The OpenAI API key is not configured.'
        );

        app(OpenAiProvider::class)->analyze(
            $this->config(apiKey: ''),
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
                ->push([
                    'status' => 'completed',
                    'output_text' => json_encode($expected),
                ], 200),
        ]);

        $result = app(OpenAiProvider::class)->analyze(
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
            app(OpenAiProvider::class)->analyze(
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
            app(OpenAiProvider::class)->analyze(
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
            'name' => 'Test OpenAI',
            'provider' => 'openai',
            'model' => 'test-model',
            'base_url' => 'https://api.openai.test/v1',
            'api_key' => $apiKey,
            'request_parameters' => $parameters,
            'is_active' => true,
        ]);
    }

    private function validAssessment(): array
    {
        $analysis = 'This dimension contains a valid descriptive analysis for testing.';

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
            'ai_explanation' => 'This is a valid assessment explanation for testing.',
        ];
    }
}
