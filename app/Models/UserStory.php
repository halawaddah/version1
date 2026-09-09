<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserStory extends Model
{
    use HasFactory;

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

    public function integration(): BelongsTo
    {
        return $this->belongsTo(Integration::class);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }
}
