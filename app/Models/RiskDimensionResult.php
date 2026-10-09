<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskDimensionResult extends Model
{
    use HasFactory;

    public const DIMENSIONS = [
        'technical_complexity',
        'requirement_clarity',
        'dependency_risk',
        'security_risk',
        'performance_risk',
        'business_impact',
    ];

    protected $fillable = [
        'risk_assessment_id',
        'dimension',
        'analysis',
    ];

    public function riskAssessment(): BelongsTo
    {
        return $this->belongsTo(RiskAssessment::class);
    }
}
