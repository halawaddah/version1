<?php

namespace App\Services\AI;

use App\Models\AiModelConfig;
use App\Models\PromptTemplate;
use App\Models\RiskAssessment;
use App\Models\RiskDimensionResult;
use App\Models\UserStory;
use App\Services\RiskScoringService;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Throwable;

class RiskAssessmentService
{
    public function __construct(
        private readonly PromptBuilder $promptBuilder,
        private readonly LlmAnalysisService $llmAnalysisService,
        private readonly RiskScoringService $riskScoringService,
    ) {}

    /**
     * Analyze a User Story using the selected active AI model
     * and the latest version of the selected active prompt template.
     */
    public function analyze(
        UserStory $userStory,
        ?int $initiatedBy = null,
        ?int $aiModelConfigId = null,
        ?int $promptTemplateId = null
    ): RiskAssessment {
        /*
        |--------------------------------------------------------------------------
        | Resolve Active AI Configuration
        |--------------------------------------------------------------------------
        */

        $aiConfig = AiModelConfig::query()
            ->where('is_active', true)
            ->when(
                $aiModelConfigId !== null,
                fn ($query) => $query->whereKey($aiModelConfigId)
            )
            ->first();

        if (! $aiConfig) {
            throw new RuntimeException(
                'No matching active AI model configuration is available.'
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Resolve Active Prompt Template
        |--------------------------------------------------------------------------
        */

        $promptTemplate = PromptTemplate::query()
            ->where('is_active', true)
            ->when(
                $promptTemplateId !== null,
                fn ($query) => $query->whereKey($promptTemplateId),
                fn ($query) => $query->where('slug', 'user-story-risk-analysis')
            )
            ->with('latestVersion')
            ->first();

        if (! $promptTemplate) {
            throw new RuntimeException(
                'No matching active prompt template is available.'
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
        | Create a new assessment for every analysis request.
        | Previous assessments are preserved.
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
            |
            | All risk detection and scoring instructions
            | are defined in the selected prompt version.
            |
            */

            $prompt = $this->promptBuilder->build(
                $userStory,
                $promptVersion
            );

            /*
            |--------------------------------------------------------------------------
            | Send to Selected LLM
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
                    $scoring = isset($risk['probability'], $risk['impact'])
                        ? $this->riskScoringService->assess(
                            $risk['probability'],
                            $risk['impact']
                        )
                        : [
                            'probability' => null,
                            'impact' => null,
                            'risk_score' => null,
                            'severity' => null,
                        ];

                    $assessment->findings()->create([
                        'type' => $risk['type'],
                        'description' => $risk['description'],
                        'technical_details' => $risk['technical_details'] ?? null,
                        'scoring_evidence' => $risk['scoring_evidence'] ?? null,
                        ...$scoring,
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
