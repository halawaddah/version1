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

            // Sprint 3 scoring instructions are appended at runtime so the
            // selected, versioned Sprint 2 prompt remains unchanged.
            $prompt .= <<<'SCORING_INSTRUCTIONS'


SPRINT 3 - EVIDENCE-BASED RISK ESTIMATION
For EACH item in identified_risks, provide three JSON fields:
probability (integer 1-5 or null), impact (integer 1-5 or null),
and scoring_evidence (a meaningful text explanation or null).

Estimate the likelihood that the IDENTIFIED risk will occur and its
potential impact on the User Story outcome, using only the supplied
story text and its explicit gaps. The risk itself may arise from an
unspecified acceptance criterion, validation rule, dependency, or
security requirement: such an observable omission is valid evidence
for estimating the REQUIREMENT RISK, even if no numerical likelihood
is stated in the story. Do not demand literal numerical figures in
order to produce an evidence-based ordinal estimate.

Probability guidance: 1=unlikely, 2=low, 3=moderate,
4=likely, 5=very likely.
Impact guidance: 1=negligible, 2=minor, 3=moderate,
4=major, 5=critical.

For each scored risk, explain separately why its probability and
impact ratings are reasonable, quoting or clearly referring to the
exact story wording (or the specific missing requirement). Do not
invent architectures, integrations, incidents or business context.
If either rating genuinely cannot be supported by the story, use
null for BOTH ratings and null for scoring_evidence. Never output
one rating without the other, and never make up a score just to
fill a field. Do NOT generate risk_score or severity; Laravel will
calculate them. Preserve the six descriptive risk_dimensions and
the ai_explanation from Sprint 2. Return the existing JSON structure.
SCORING_INSTRUCTIONS;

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
                        ? $this->riskScoringService->assess($risk['probability'], $risk['impact'])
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
