<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiskMitigationExecution extends Model
{
    // Changes to execution status are owned by the tracking service.
    protected $guarded = ['id', 'status', 'started_at', 'completed_at', 'updated_by'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function mitigation(): BelongsTo
    {
        return $this->belongsTo(RiskMitigation::class, 'risk_mitigation_id');
    }

    public function audits(): HasMany
    {
        return $this->hasMany(RiskMitigationExecutionAudit::class)->orderByDesc('id');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
