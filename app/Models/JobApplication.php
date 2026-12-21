<?php

namespace App\Models;

use App\Enums\ApplicationStage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobApplication extends Model
{
    protected $fillable = [
        'user_id',
        'job_opportunity_id',
        'stage',
        'applied_at',
        'submission_mode',
        'form_payload',
        'unknown_questions',
        'recruiter_name',
        'recruiter_email',
        'recruiter_phone',
        'next_step_at',
        'next_step_description',
        'notes',
        'last_activity_at',
    ];

    protected function casts(): array
    {
        return [
            'stage' => ApplicationStage::class,
            'applied_at' => 'datetime',
            'next_step_at' => 'datetime',
            'last_activity_at' => 'datetime',
            'form_payload' => 'array',
            'unknown_questions' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function opportunity(): BelongsTo
    {
        return $this->belongsTo(JobOpportunity::class, 'job_opportunity_id');
    }

    public function stageHistories(): HasMany
    {
        return $this->hasMany(ApplicationStageHistory::class)->orderByDesc('created_at');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(CommunicationMessage::class)->orderByDesc('received_at');
    }

    public function pendingApprovals(): HasMany
    {
        return $this->hasMany(PendingApproval::class);
    }

    public function transitionTo(
        ApplicationStage $newStage,
        string $actor = 'user',
        ?string $reason = null,
        array $metadata = []
    ): bool {
        $previous = $this->stage instanceof ApplicationStage ? $this->stage : ApplicationStage::tryFrom((string) $this->stage);

        if ($previous === $newStage) {
            return false;
        }

        $this->stage = $newStage;
        $this->last_activity_at = now();

        if ($newStage === ApplicationStage::CandidaturaRealizada && ! $this->applied_at) {
            $this->applied_at = now();
        }

        $this->save();

        $this->stageHistories()->create([
            'from_stage' => $previous?->value,
            'to_stage' => $newStage->value,
            'actor' => $actor,
            'reason' => $reason,
            'metadata' => $metadata ?: null,
            'created_at' => now(),
        ]);

        AuditLog::record(
            userId: $this->user_id,
            actor: $actor,
            action: 'application.stage_changed',
            description: sprintf(
                'Etapa alterada de "%s" para "%s"%s',
                $previous?->label() ?? 'Início',
                $newStage->label(),
                $reason ? " ({$reason})" : ''
            ),
            entityType: self::class,
            entityId: $this->id,
            context: ['from' => $previous?->value, 'to' => $newStage->value, 'metadata' => $metadata]
        );

        return true;
    }
}
