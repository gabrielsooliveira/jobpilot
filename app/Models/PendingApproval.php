<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PendingApproval extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'status',
        'title',
        'description',
        'job_application_id',
        'communication_message_id',
        'payload',
        'user_response',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'user_response' => 'array',
            'decided_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class, 'job_application_id');
    }

    public function message(): BelongsTo
    {
        return $this->belongsTo(CommunicationMessage::class, 'communication_message_id');
    }
}
