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
                    'present',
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
                    'array:type,description,technical_details,probability,impact,scoring_evidence',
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

                // Legacy Sprint 2 responses may omit scoring fields.
                // New scored findings must supply a complete, evidenced pair.
                'identified_risks.*.probability' => ['nullable', 'integer', 'between:1,5', 'required_with:identified_risks.*.impact'],
                'identified_risks.*.impact' => ['nullable', 'integer', 'between:1,5', 'required_with:identified_risks.*.probability'],
                'identified_risks.*.scoring_evidence' => ['nullable', 'string', 'min:10'],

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

        // Cross-field validation: a scored finding must provide both
        // ratings and supporting evidence. Unscored legacy findings remain
        // valid, so existing Sprint 2 data and tests are not broken.
        $validator->after(function ($validator) use ($response): void {
            foreach ($response['identified_risks'] ?? [] as $index => $risk) {
                if (! is_array($risk)) {
                    continue;
                }

                $probability = $risk['probability'] ?? null;
                $impact = $risk['impact'] ?? null;
                $evidence = $risk['scoring_evidence'] ?? null;
                $hasProbability = $probability !== null;
                $hasImpact = $impact !== null;

                if ($hasProbability !== $hasImpact) {
                    $validator->errors()->add(
                        "identified_risks.{$index}.probability",
                        'Probability and impact must both be set or both be null.'
                    );
                }

                if ($hasProbability && $hasImpact && ! filled($evidence)) {
                    $validator->errors()->add(
                        "identified_risks.{$index}.scoring_evidence",
                        'A scored risk must include supporting scoring evidence.'
                    );
                }
            }
        });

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
