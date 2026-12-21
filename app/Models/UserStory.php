<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class UserStory extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'integration_id',
        'project_id',
        'external_id',
        'external_ref',
        'external_url',
        'subject',
        'description',
        'status',
        'sprint',
        'received_at',

        // Legacy Taiga fields - will be removed later.
        'taiga_user_story_id',
        'taiga_ref',
        'taiga_project_id',
        'taiga_url',
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'datetime',
        ];
    }

    /**
     * Integration source for this User Story.
     */
    public function integration(): BelongsTo
    {
        return $this->belongsTo(Integration::class);
    }

    /**
     * Project that owns this User Story.
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * All AI risk assessments performed for this User Story.
     *
     * Used to display Assessment History.
     */
    public function riskAssessments(): HasMany
    {
        return $this->hasMany(RiskAssessment::class)
            ->latest();
    }

    /**
     * Latest AI risk assessment performed for this User Story.
     */
    public function latestRiskAssessment(): HasOne
    {
        return $this->hasOne(RiskAssessment::class)
            ->latestOfMany();
    }
}
