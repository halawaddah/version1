<?php

namespace Tests\Unit;

use App\Services\AI\LlmResponseValidator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LlmResponseValidatorTest extends TestCase
{
    private LlmResponseValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new LlmResponseValidator();
    }

    private function validResponse(): array
    {
        return [
            'identified_risks' => [
                [
                    'type' => 'Requirement Ambiguity',
                    'description' => 'The login failure behavior is not specified.',
                    'technical_details' => 'Expected failure handling is unclear.',
                ],
            ],
            'risk_dimensions' => [
                'technical_complexity' =>
                    'The story does not provide enough technical implementation details.',

                'requirement_clarity' =>
                    'The expected behavior for unsuccessful login attempts is unclear.',

                'dependency_risk' =>
                    'No external dependencies are explicitly described in the story.',

                'security_risk' =>
                    'The story does not specify detailed security requirements.',

                'performance_risk' =>
                    'The story does not specify any response time expectations.',

                'business_impact' =>
                    'Unclear login requirements may affect the user experience.',
            ],
            'ai_explanation' =>
                'This assessment identifies uncertainties supported by the User Story.',
        ];
    }

    public function test_it_accepts_a_valid_response(): void
    {
        $response = $this->validResponse();

        $result = $this->validator->validate($response);

        $this->assertEqualsCanonicalizing($response, $result);
    }

    public function test_it_accepts_an_empty_risk_list(): void
    {
        $response = $this->validResponse();
        $response['identified_risks'] = [];

        $result = $this->validator->validate($response);

        $this->assertSame([], $result['identified_risks']);
    }

    public function test_it_rejects_missing_risk_dimensions(): void
    {
        $response = $this->validResponse();

        unset($response['risk_dimensions']);

        $this->expectException(ValidationException::class);

        $this->validator->validate($response);
    }

    public function test_it_rejects_a_missing_dimension(): void
    {
        $response = $this->validResponse();

        unset($response['risk_dimensions']['security_risk']);

        $this->expectException(ValidationException::class);

        $this->validator->validate($response);
    }

    public function test_it_rejects_an_extra_dimension(): void
    {
        $response = $this->validResponse();

        $response['risk_dimensions']['financial_risk'] =
            'This is an additional unsupported risk dimension.';

        $this->expectException(ValidationException::class);

        $this->validator->validate($response);
    }

    public function test_it_rejects_risk_levels_instead_of_analysis(): void
    {
        $response = $this->validResponse();

        $response['risk_dimensions']['security_risk'] = 'High';

        $this->expectException(ValidationException::class);

        $this->validator->validate($response);
    }

    public function test_it_rejects_a_short_risk_description(): void
    {
        $response = $this->validResponse();

        $response['identified_risks'][0]['description'] = 'Short';

        $this->expectException(ValidationException::class);

        $this->validator->validate($response);
    }

    public function test_it_rejects_a_short_ai_explanation(): void
    {
        $response = $this->validResponse();

        $response['ai_explanation'] = 'Too short';

        $this->expectException(ValidationException::class);

        $this->validator->validate($response);
    }
}
