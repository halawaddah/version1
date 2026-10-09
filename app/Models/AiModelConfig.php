<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AiModelConfig extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'provider',
        'model',
        'base_url',
        'api_key',
        'request_parameters',
        'is_active',
    ];

    protected $hidden = [
        'api_key',
    ];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'request_parameters' => 'array',
            'is_active' => 'boolean',
        ];
    }
}
