<?php

namespace App\Services;

use App\Models\RiskMitigation;
use App\Models\RiskMitigationExecution;
use App\Models\RiskMitigationExecutionAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class RiskMitigationExecutionService
{
    public const STATUSES = ['not_started', 'in_progress', 'blocked', 'completed'];

    /** Create a tracking record for an approved recommendation. */
    public function activate(RiskMitigation $mitigation, User $actor, string $reason): void
    {
        DB::transaction(function () use ($mitigation, $actor, $reason): void {
            $mitigation = RiskMitigation::query()->lockForUpdate()->findOrFail($mitigation->id);
            $this->ensureApproved($mitigation);
            if ($mitigation->execution()->exists()) {
                throw ValidationException::withMessages(['execution' => 'Tracking has already been started for this recommendation.']);
            }
            $execution = new RiskMitigationExecution();
            $execution->forceFill([
                'risk_mitigation_id' => $mitigation->id,
                'status' => 'not_started',
                'updated_by' => $actor->id,
            ])->save();
            $this->record($execution, $actor, null, 'not_started', $reason);
        });
    }

    public function changeStatus(RiskMitigation $mitigation, User $actor, string $status, string $reason): void
    {
        DB::transaction(function () use ($mitigation, $actor, $status, $reason): void {
            // Lock mitigation first: match lock ordering with review service.
            $mitigation = RiskMitigation::query()->lockForUpdate()->findOrFail($mitigation->id);
            $this->ensureApproved($mitigation);
            $execution = RiskMitigationExecution::query()
                ->where('risk_mitigation_id', $mitigation->id)->lockForUpdate()->first();
            if (! $execution) {
                throw ValidationException::withMessages(['execution' => 'Activate tracking before updating execution status.']);
            }
            if (! in_array($status, self::STATUSES, true)) {
                throw ValidationException::withMessages(['status' => 'Invalid execution status.']);
            }
            $old = $execution->status;
            if ($old === $status) {
                throw ValidationException::withMessages(['status' => 'The execution status has not changed.']);
            }
            // Completed actions may be reopened, but must provide a documented reason.
            $startedAt = $execution->started_at;
            if (in_array($status, ['in_progress', 'blocked', 'completed'], true) && $startedAt === null) {
                $startedAt = now();
            }
            $execution->forceFill([
                'status' => $status,
                'updated_by' => $actor->id,
                'started_at' => $startedAt,
                'completed_at' => $status === 'completed' ? now() : null,
            ])->save();
            $this->record($execution, $actor, $old, $status, $reason);
        });
    }

    private function ensureApproved(RiskMitigation $mitigation): void
    {
        if ($mitigation->status !== 'approved') {
            throw ValidationException::withMessages(['execution' => 'Only approved recommendations may be tracked or updated.']);
        }
        if (! $mitigation->riskFinding()->whereHas('riskAssessment',
            fn ($query) => $query->where('status', 'completed'))->exists()) {
            throw ValidationException::withMessages(['execution' => 'The risk assessment must be completed.']);
        }
    }

    private function record(RiskMitigationExecution $execution, User $actor, ?string $old, string $new, string $reason): void
    {
        RiskMitigationExecutionAudit::create([
            'risk_mitigation_execution_id' => $execution->id,
            'user_id' => $actor->id,
            'old_status' => $old,
            'new_status' => $new,
            'reason' => trim($reason),
        ]);
    }
}
