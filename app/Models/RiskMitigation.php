<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function riskFinding(): BelongsTo
    {
        return $this->belongsTo(RiskFinding::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
