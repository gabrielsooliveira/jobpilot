<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoutineRun extends Model
{
    protected $fillable = [
        'user_id',
        'trigger',
        'status',
        'steps',
        'summary',
        'jobs_found',
        'jobs_analyzed',
        'applications_submitted',
        'approvals_created',
        'emails_processed',
        'whatsapp_processed',
        'stages_updated',
        'started_at',
        'finished_at',
    ];

    protected function casts(): array
    {
        return [
            'steps' => 'array',
            'started_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
