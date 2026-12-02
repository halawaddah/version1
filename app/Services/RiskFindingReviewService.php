<?php

namespace App\Services;

use App\Models\RiskFinding;
use App\Models\RiskFindingAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RiskFindingReviewService
{
    public function __construct(private readonly RiskScoringService $scoring) {}

    /** @param array{probability:int,impact:int,reason:string,scoring_evidence:string} $input */
    public function update(RiskFinding $finding, User $actor, array $input): void
    {
        DB::transaction(function () use ($finding, $actor, $input): void {
            $finding = RiskFinding::query()->lockForUpdate()->findOrFail($finding->id);
            $this->ensureCompleted($finding);

            $old = $this->snapshot($finding);
            $scoring = $this->scoring->assess($input['probability'], $input['impact']);
            $new = [...$scoring, 'scoring_evidence' => $input['scoring_evidence'], 'review_status' => 'pending'];

            // No-op changes should not manufacture audit entries.
            if ($old['probability'] === $new['probability']
                && $old['impact'] === $new['impact']
                && $old['scoring_evidence'] === $new['scoring_evidence']
                && $old['review_status'] === 'pending') {
                throw ValidationException::withMessages(['probability' => 'No changes were made.']);
            }

            $finding->fill($new + ['reviewed_by' => null, 'reviewed_at' => null]);
            $finding->save();
            $this->audit($finding, $actor, 'updated', $old, $this->snapshot($finding), $input['reason']);
        });
    }

    public function approve(RiskFinding $finding, User $actor, string $reason): void
    {
        DB::transaction(function () use ($finding, $actor, $reason): void {
            $finding = RiskFinding::query()->lockForUpdate()->findOrFail($finding->id);
            $this->ensureCompleted($finding);

            if ($finding->review_status === 'approved') {
                throw ValidationException::withMessages(['review' => 'This finding is already approved.']);
            }
            if ($finding->risk_score === null || $finding->probability === null || $finding->impact === null) {
                throw ValidationException::withMessages(['review' => 'Assign evidence-backed scores before approval.']);
            }
            // Separation of duties applies to every edit in this assessment, not just this finding.
            if (RiskFindingAudit::query()
                ->where('risk_assessment_id', $finding->risk_assessment_id)
                ->where('user_id', $actor->id)
                ->where('action', 'updated')
                ->exists()) {
                throw ValidationException::withMessages(['review' => 'An editor cannot approve the same assessment.']);
            }
            $old = $this->snapshot($finding);
            $finding->forceFill(['review_status' => 'approved', 'reviewed_by' => $actor->id, 'reviewed_at' => now()])->save();
            $this->audit($finding, $actor, 'approved', $old, $this->snapshot($finding), $reason);
        });
    }

    private function ensureCompleted(RiskFinding $finding): void
    {
        if ($finding->riskAssessment()->where('status', 'completed')->doesntExist()) {
            throw ValidationException::withMessages(['review' => 'Only completed assessments can be reviewed.']);
        }
    }

    private function snapshot(RiskFinding $finding): array
    {
        return $finding->only(['probability', 'impact', 'risk_score', 'severity', 'scoring_evidence', 'review_status', 'reviewed_by', 'reviewed_at']);
    }

    private function audit(RiskFinding $finding, User $actor, string $action, array $old, array $new, string $reason): void
    {
        RiskFindingAudit::create([
            'risk_finding_id' => $finding->id,
            'risk_assessment_id' => $finding->risk_assessment_id,
            'user_id' => $actor->id,
            'action' => $action,
            'old_values' => $old,
            'new_values' => $new,
            'reason' => $reason,
        ]);
    }
}
