<?php

namespace App\Models;

use App\Enums\AutonomyMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CandidateProfile extends Model
{
    protected $fillable = [
        'user_id',
        'headline',
        'summary',
        'target_roles',
        'areas',
        'years_experience',
        'education',
        'experiences',
        'technical_skills',
        'behavioral_skills',
        'languages',
        'preferred_locations',
        'work_models',
        'contract_types',
        'desired_salary_min',
        'desired_salary_max',
        'resume_path',
        'resume_text',
        'linkedin_url',
        'github_url',
        'portfolio_url',
        'phone',
        'autonomy_mode',
        'min_auto_apply_score',
        'daily_apply_limit',
        'ai_provider',
        'ai_model',
        'ai_api_key',
        'ai_base_url',
        'email_config',
        'whatsapp_config',
        'lgpd_consent_at',
        'profile_improvement_tips',
    ];

    protected $hidden = [
        'ai_api_key',
        'email_config',
        'whatsapp_config',
    ];

    protected function casts(): array
    {
        return [
            'target_roles' => 'array',
            'areas' => 'array',
            'education' => 'array',
            'experiences' => 'array',
            'technical_skills' => 'array',
            'behavioral_skills' => 'array',
            'languages' => 'array',
            'preferred_locations' => 'array',
            'work_models' => 'array',
            'contract_types' => 'array',
            'autonomy_mode' => AutonomyMode::class,
            'ai_api_key' => 'encrypted',
            'email_config' => 'encrypted:array',
            'whatsapp_config' => 'encrypted:array',
            'lgpd_consent_at' => 'datetime',
            'profile_improvement_tips' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * All skills combined for fast comparison.
     *
     * @return array<int, string>
     */
    public function allSkills(): array
    {
        return array_values(array_unique(array_merge(
            $this->technical_skills ?? [],
            $this->behavioral_skills ?? [],
        )));
    }
}
