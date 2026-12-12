<?php

namespace App\Services;

use App\Models\RiskMitigation;
use App\Models\RiskMitigationAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RiskMitigationReviewService
{
    /** @param array{recommendation:string,rationale:?string,reason:string} $input */
    public function update(RiskMitigation $mitigation, User $actor, array $input): void
    {
        DB::transaction(function () use ($mitigation, $actor, $input): void {
            $mitigation = RiskMitigation::query()->lockForUpdate()->findOrFail($mitigation->id);
            $this->ensureCompleted($mitigation);
            $old = $this->snapshot($mitigation);
            $recommendation = trim($input['recommendation']);
            $rationale = trim($input['rationale'] ?? '');
            if ($recommendation === trim($mitigation->recommendation)
                && $rationale === trim($mitigation->rationale ?? '')) {
                throw ValidationException::withMessages(['recommendation' => 'No changes were made.']);
            }
            // Edits to approved recommendations revoke their approval.
            $mitigation->forceFill([
                'recommendation' => $recommendation,
                'rationale' => $rationale === '' ? null : $rationale,
                'status' => 'pending',
                'reviewed_by' => null,
                'reviewed_at' => null,
            ])->save();
            $this->audit($mitigation, $actor, 'updated', $old, $this->snapshot($mitigation), $input['reason']);
        });
    }

    public function approve(RiskMitigation $mitigation, User $actor, string $reason): void
    {
        DB::transaction(function () use ($mitigation, $actor, $reason): void {
            $mitigation = RiskMitigation::query()->lockForUpdate()->findOrFail($mitigation->id);
            $this->ensureCompleted($mitigation);
            if ($mitigation->status !== 'pending') {
                throw ValidationException::withMessages(['review' => 'A recommendation must have a recorded human revision before approval.']);
            }
            if (trim($mitigation->recommendation) === '') {
                throw ValidationException::withMessages(['review' => 'Cannot approve an empty recommendation.']);
            }
            if (RiskMitigationAudit::query()->where('risk_mitigation_id', $mitigation->id)
                ->where('user_id', $actor->id)->where('action', 'updated')->exists()) {
                throw ValidationException::withMessages(['review' => 'An editor cannot approve the recommendation they edited.']);
            }
            $old = $this->snapshot($mitigation);
            $mitigation->forceFill(['status' => 'approved', 'reviewed_by' => $actor->id, 'reviewed_at' => now()])->save();
            $this->audit($mitigation, $actor, 'approved', $old, $this->snapshot($mitigation), $reason);
        });
    }

    private function ensureCompleted(RiskMitigation $mitigation): void
    {
        if ($mitigation->riskFinding()->whereHas('riskAssessment', fn ($query) => $query->where('status', 'completed'))->doesntExist()) {
            throw ValidationException::withMessages(['review' => 'Only completed assessments can be reviewed.']);
        }
    }

    private function snapshot(RiskMitigation $mitigation): array
    {
        return $mitigation->only(['recommendation', 'rationale', 'status', 'reviewed_by', 'reviewed_at']);
    }

    private function audit(RiskMitigation $mitigation, User $actor, string $action, array $old, array $new, string $reason): void
    {
        RiskMitigationAudit::create([
            'risk_mitigation_id' => $mitigation->id,
            'user_id' => $actor->id,
            'action' => $action,
            'old_values' => $old,
            'new_values' => $new,
            'reason' => $reason,
        ]);
    }
}
