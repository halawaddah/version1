<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiskMitigation extends Model
{
    protected $fillable = [
        'risk_finding_id',
        'recommendation',
        'rationale',
        'source',
        'created_by',
    ];

    // The status is intentionally not mass assignable. Sprint 4's review
    // workflow will own the transition out of draft.

    protected function casts(): array
    {
        return ['reviewed_at' => 'datetime'];
    }

    public function audits(): HasMany
    {
        return $this->hasMany(RiskMitigationAudit::class)->orderByDesc('id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function execution(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(RiskMitigationExecution::class);
    }

    public function riskFinding(): BelongsTo
    {
        return $this->belongsTo(RiskFinding::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
