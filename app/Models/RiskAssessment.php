<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RiskAssessment extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_story_id',
        'ai_model_config_id',
        'prompt_template_version_id',
        'prompt_version',
        'status',
        'raw_response',
        'ai_explanation',
        'created_by',
        'analyzed_at',
    ];

    protected function casts(): array
    {
        return [
            'raw_response' => 'array',
            'prompt_version' => 'integer',
            'analyzed_at' => 'datetime',
        ];
    }

    public function userStory(): BelongsTo
    {
        return $this->belongsTo(UserStory::class);
    }

    public function aiModelConfig(): BelongsTo
    {
        return $this->belongsTo(AiModelConfig::class);
    }

    public function promptTemplateVersion(): BelongsTo
    {
        return $this->belongsTo(PromptTemplateVersion::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    public function findings(): HasMany
    {
        return $this->hasMany(RiskFinding::class);
    }

    public function dimensionResults(): HasMany
    {
        return $this->hasMany(RiskDimensionResult::class);
    }
}
