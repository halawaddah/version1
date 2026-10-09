<?php

namespace App\Services\AI;

use App\Models\AiModelConfig;
use App\Models\PromptTemplate;
use App\Models\RiskAssessment;
use App\Models\RiskDimensionResult;
use App\Models\UserStory;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class RiskAssessmentService
{
    public function __construct(
        private readonly PromptBuilder $promptBuilder,
        private readonly LlmAnalysisService $llmAnalysisService,
    ) {}

    /**
     * Analyze a User Story using the active AI configuration
     * and the latest active risk-analysis prompt version.
     */
    public function analyze(
        UserStory $userStory,
        ?int $initiatedBy = null
    ): RiskAssessment {
        /*
        |--------------------------------------------------------------------------
        | Resolve Active AI Configuration
        |--------------------------------------------------------------------------
        */

        $aiConfig = AiModelConfig::query()
            ->where('is_active', true)
            ->first();

        if (! $aiConfig) {
            throw new RuntimeException(
                'No active AI model configuration is available.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Resolve Active Prompt Template
        |--------------------------------------------------------------------------
        */

        $promptTemplate = PromptTemplate::query()
            ->where('slug', 'user-story-risk-analysis')
            ->where('is_active', true)
            ->with('latestVersion')
            ->first();

        if (! $promptTemplate) {
            throw new RuntimeException(
                'No active User Story risk analysis prompt template is available.'
            );
        }

        $promptVersion = $promptTemplate->latestVersion;

        if (! $promptVersion) {
            throw new RuntimeException(
                'The active prompt template does not contain a prompt version.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Create Assessment Record
        |--------------------------------------------------------------------------
        |
        | We create the record before calling the LLM so the analysis process
        | can be tracked even if the external AI request fails.
        |
        */

        $assessment = RiskAssessment::create([
            'user_story_id' => $userStory->id,
            'ai_model_config_id' => $aiConfig->id,
            'prompt_template_version_id' => $promptVersion->id,
            'prompt_version' => $promptVersion->version,
            'status' => 'processing',
            'created_by' => $initiatedBy,
        ]);

        try {
            /*
            |--------------------------------------------------------------------------
            | Build Final Prompt
            |--------------------------------------------------------------------------
            */

            $prompt = $this->promptBuilder->build(
                $userStory,
                $promptVersion
            );

            /*
            |--------------------------------------------------------------------------
            | Send to LLM + Validate Structured Response
            |--------------------------------------------------------------------------
            */

            $result = $this->llmAnalysisService->analyze(
                $aiConfig,
                $prompt
            );

            /*
            |--------------------------------------------------------------------------
            | Persist Validated Analysis
            |--------------------------------------------------------------------------
            */

            DB::transaction(function () use (
                $assessment,
                $result
            ): void {
                $assessment->update([
                    'status' => 'completed',
                    'raw_response' => $result,
                    'ai_explanation' => $result['ai_explanation'],
                    'analyzed_at' => now(),
                ]);

                /*
                |--------------------------------------------------------------------------
                | Store Identified Risks
                |--------------------------------------------------------------------------
                */

                foreach ($result['identified_risks'] as $risk) {
                    $assessment->findings()->create([
                        'type' => $risk['type'],
                        'description' => $risk['description'],
                        'technical_details' => $risk['technical_details'] ?? null,
                    ]);
                }

                /*
                |--------------------------------------------------------------------------
                | Store Six Risk Dimensions
                |--------------------------------------------------------------------------
                */

                foreach (RiskDimensionResult::DIMENSIONS as $dimension) {
                    $assessment->dimensionResults()->create([
                        'dimension' => $dimension,
                        'analysis' => $result['risk_dimensions'][$dimension],
                    ]);
                }
            });

            return $assessment->fresh([
                'userStory.project',
                'aiModelConfig',
                'promptTemplateVersion.promptTemplate',
                'findings',
                'dimensionResults',
                'creator',
            ]);
        } catch (Throwable $exception) {
            /*
            |--------------------------------------------------------------------------
            | Mark Failed Assessment
            |--------------------------------------------------------------------------
            */

            $assessment->update([
                'status' => 'failed',
            ]);

            throw $exception;
        }
    }
}
