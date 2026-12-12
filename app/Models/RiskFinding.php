<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiskFinding extends Model
{
    use HasFactory;

    protected $fillable = [
        'risk_assessment_id',
        'type',
        'description',
        'technical_details',
        'probability',
        'impact',
        'risk_score',
        'severity',
        'scoring_evidence',
        'review_status',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'probability' => 'integer',
            'impact' => 'integer',
            'risk_score' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    /** Recommendations belong to a specific finding, not to the whole assessment. */
    public function mitigations(): HasMany
    {
        return $this->hasMany(RiskMitigation::class);
    }

    public function audits(): HasMany
    {
        return $this->hasMany(RiskFindingAudit::class)->orderByDesc('id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function riskAssessment(): BelongsTo
    {
        return $this->belongsTo(RiskAssessment::class);
    }
}
