<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobPlatform extends Model
{
    protected $fillable = [
        'slug',
        'name',
        'category',
        'integration_mode',
        'base_url',
        'is_active',
        'supports_auto_apply',
        'config',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'supports_auto_apply' => 'boolean',
            'config' => 'array',
            'last_synced_at' => 'datetime',
        ];
    }

    public function opportunities(): HasMany
    {
        return $this->hasMany(JobOpportunity::class);
    }
}
