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
    ) {
    }

    /**
     * Preserve the existing synchronous analysis interface.
     */
    public function analyze(
        UserStory $userStory,
        ?int $initiatedBy = null,
        ?int $aiModelConfigId = null,
        ?int $promptTemplateId = null
    ): RiskAssessment {
        $assessment = $this->createPendingAssessment(
            $userStory,
            $initiatedBy,
            $aiModelConfigId,
            $promptTemplateId
        );

        return $this->processAssessment($assessment);
    }

    /**
     * Create an assessment without calling the AI provider.
     *
     * The selected model and prompt version are stored immediately
     * so a queued job uses the same configuration later.
     */
    public function createPendingAssessment(
        UserStory $userStory,
        ?int $initiatedBy = null,
        ?int $aiModelConfigId = null,
        ?int $promptTemplateId = null
    ): RiskAssessment {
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

        $promptTemplate = PromptTemplate::query()
            ->where('is_active', true)
            ->when(
                $promptTemplateId !== null,
                fn ($query) => $query->whereKey($promptTemplateId),
                fn ($query) => $query->where(
                    'slug',
                    'user-story-risk-analysis'
                )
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

        return RiskAssessment::create([
            'user_story_id' => $userStory->id,
            'ai_model_config_id' => $aiConfig->id,
            'prompt_template_version_id' => $promptVersion->id,
            'prompt_version' => $promptVersion->version,
            'status' => 'processing',
            'created_by' => $initiatedBy,
        ]);
    }

    /**
     * Process an existing assessment.
     *
     * This method does not create another assessment record.
     */
    public function processAssessment(
        RiskAssessment $assessment
    ): RiskAssessment {
        $assessment->refresh();

        if ($assessment->status === 'completed') {
            return $this->loadAssessmentRelations($assessment);
        }

        if ($assessment->status !== 'processing') {
            throw new RuntimeException(
                'Only processing risk assessments can be analyzed.'
            );
        }

        $assessment->loadMissing([
            'userStory',
            'aiModelConfig',
            'promptTemplateVersion',
        ]);

        $userStory = $assessment->userStory;
        $aiConfig = $assessment->aiModelConfig;
        $promptVersion = $assessment->promptTemplateVersion;

        try {
            if (! $userStory) {
                throw new RuntimeException(
                    'The assessment user story is unavailable.'
                );
            }

            if (! $aiConfig) {
                throw new RuntimeException(
                    'The assessment AI model configuration is unavailable.'
                );
            }

            if (! $promptVersion) {
                throw new RuntimeException(
                    'The assessment prompt version is unavailable.'
                );
            }

            $prompt = $this->promptBuilder->build(
                $userStory,
                $promptVersion
            );

            $result = $this->llmAnalysisService->analyze(
                $aiConfig,
                $prompt
            );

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

                foreach ($result['identified_risks'] as $risk) {
                    $scoring = isset(
                        $risk['probability'],
                        $risk['impact']
                    )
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
                        'technical_details' =>
                            $risk['technical_details'] ?? null,
                        'scoring_evidence' =>
                            $risk['scoring_evidence'] ?? null,
                        ...$scoring,
                    ]);
                }

                foreach (
                    RiskDimensionResult::DIMENSIONS as $dimension
                ) {
                    $assessment->dimensionResults()->create([
                        'dimension' => $dimension,
                        'analysis' =>
                            $result['risk_dimensions'][$dimension],
                    ]);
                }
            });

            return $this->loadAssessmentRelations($assessment);
        } catch (Throwable $exception) {
            $assessment->update([
                'status' => 'failed',
            ]);

            throw $exception;
        }
    }

    /**
     * Return the assessment with the relations expected
     * by existing application code.
     */
    private function loadAssessmentRelations(
        RiskAssessment $assessment
    ): RiskAssessment {
        return $assessment->fresh([
            'userStory.project',
            'aiModelConfig',
            'promptTemplateVersion.promptTemplate',
            'findings',
            'dimensionResults',
            'creator',
        ]);
    }
}
