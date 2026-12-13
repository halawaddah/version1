<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RiskMitigationExecutionAudit extends Model
{
    protected $guarded = ['id'];

    public function execution(): BelongsTo
    {
        return $this->belongsTo(RiskMitigationExecution::class, 'risk_mitigation_execution_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
