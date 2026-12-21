<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class JobOpportunity extends Model
{
    protected $fillable = [
        'user_id',
        'job_platform_id',
        'external_id',
        'fingerprint',
        'title',
        'company',
        'location',
        'work_model',
        'contract_type',
        'salary_min',
        'salary_max',
        'salary_currency',
        'url',
        'description',
        'requirements',
        'posted_at',
        'compatibility_score',
        'adherence_level',
        'matched_skills',
        'missing_skills',
        'recommendation_reason',
        'analyzed_at',
        'analysis_provider',
        'is_archived',
    ];

    protected function casts(): array
    {
        return [
            'requirements' => 'array',
            'matched_skills' => 'array',
            'missing_skills' => 'array',
            'posted_at' => 'datetime',
            'analyzed_at' => 'datetime',
            'is_archived' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function platform(): BelongsTo
    {
        return $this->belongsTo(JobPlatform::class, 'job_platform_id');
    }

    public function application(): HasOne
    {
        return $this->hasOne(JobApplication::class);
    }

    public static function makeFingerprint(string $company, string $title, ?string $url = null): string
    {
        $normalized = mb_strtolower(trim($company)).'|'.mb_strtolower(trim($title));
        if ($url) {
            $parsed = parse_url(trim($url));
            $hostPath = ($parsed['host'] ?? '').($parsed['path'] ?? '');
            if ($hostPath !== '') {
                $normalized = mb_strtolower($hostPath);
            }
        }

        return hash('sha256', $normalized);
    }
}
