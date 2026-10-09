<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PromptTemplate extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    /**
     * All versions belonging to this prompt template.
     */
    public function versions(): HasMany
    {
        return $this->hasMany(PromptTemplateVersion::class)
            ->orderByDesc('version');
    }

    /**
     * Latest version of this prompt template.
     */
    public function latestVersion(): HasOne
    {
        return $this->hasOne(PromptTemplateVersion::class)
            ->latestOfMany('version');
    }
}
