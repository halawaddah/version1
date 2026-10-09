<?php

namespace App\Services\AI;

use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LlmResponseValidator
{
    /**
     * Validate and normalize a structured LLM risk assessment response.
     *
     * @throws ValidationException
     */
    public function validate(array $response): array
    {
        $dimensionRules = $this->dimensionAnalysisRules();

        $validator = Validator::make(
            $response,
            [
                /*
                |--------------------------------------------------------------------------
                | Top-Level Structure
                |--------------------------------------------------------------------------
                */

                'identified_risks' => [
                    'required',
                    'array',
                ],

                'risk_dimensions' => [
                    'required',
                    'array:technical_complexity,requirement_clarity,dependency_risk,security_risk,performance_risk,business_impact',
                ],

                'ai_explanation' => [
                    'required',
                    'string',
                    'min:20',
                ],

                /*
                |--------------------------------------------------------------------------
                | Identified Risks
                |--------------------------------------------------------------------------
                */

                'identified_risks.*' => [
                    'required',
                    'array:type,description,technical_details',
                ],

                'identified_risks.*.type' => [
                    'required',
                    'string',
                    'max:255',
                ],

                'identified_risks.*.description' => [
                    'required',
                    'string',
                    'min:10',
                ],

                'identified_risks.*.technical_details' => [
                    'nullable',
                    'string',
                ],

                /*
                |--------------------------------------------------------------------------
                | Six EPC-02 Risk Dimensions
                |--------------------------------------------------------------------------
                |
                | Sprint 2 requires descriptive AI analysis for each dimension.
                |
                | Risk levels such as:
                | Low / Medium / High / Critical
                |
                | belong to a later sprint and are therefore rejected here.
                |
                */

                'risk_dimensions.technical_complexity' => $dimensionRules,

                'risk_dimensions.requirement_clarity' => $dimensionRules,

                'risk_dimensions.dependency_risk' => $dimensionRules,

                'risk_dimensions.security_risk' => $dimensionRules,

                'risk_dimensions.performance_risk' => $dimensionRules,

                'risk_dimensions.business_impact' => $dimensionRules,
            ],
            [
                'identified_risks.required' => 'The LLM response does not contain identified risks.',

                'risk_dimensions.required' => 'The LLM response does not contain risk dimensions.',

                'ai_explanation.required' => 'The LLM response does not contain an AI explanation.',

                'ai_explanation.min' => 'The AI explanation is too short.',

                'identified_risks.*.description.min' => 'Each identified risk must contain a meaningful description.',
            ]
        );

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        return $validator->validated();
    }

    /**
     * Validation rules for a Sprint 2 risk dimension.
     *
     * A dimension must contain descriptive analysis rather than
     * a Sprint 3 risk level such as Low, Medium, High, or Critical.
     */
    private function dimensionAnalysisRules(): array
    {
        return [
            'required',
            'string',
            'min:20',

            function (
                string $attribute,
                mixed $value,
                Closure $fail
            ): void {
                if (! is_string($value)) {
                    return;
                }

                $normalizedValue = Str::lower(
                    trim($value)
                );

                $riskLevels = [
                    'low',
                    'medium',
                    'high',
                    'critical',
                ];

                if (in_array(
                    $normalizedValue,
                    $riskLevels,
                    true
                )) {
                    $dimension = Str::headline(
                        Str::after(
                            $attribute,
                            'risk_dimensions.'
                        )
                    );

                    $fail(
                        "{$dimension} must contain descriptive analysis, not a risk level."
                    );
                }
            },
        ];
    }
}
