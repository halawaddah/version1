<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PromptTemplateVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'prompt_template_id',
        'version',
        'content',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
        ];
    }

    /**
     * Prompt template that owns this version.
     */
    public function promptTemplate(): BelongsTo
    {
        return $this->belongsTo(PromptTemplate::class);
    }

    /**
     * User who created this prompt version.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }
}
