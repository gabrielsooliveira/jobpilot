<?php

namespace App\Models;

use App\Enums\MessageClassification;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CommunicationMessage extends Model
{
    protected $fillable = [
        'user_id',
        'job_application_id',
        'channel',
        'direction',
        'external_message_id',
        'sender_name',
        'sender_contact',
        'subject',
        'body',
        'classification',
        'ai_summary',
        'suggested_reply',
        'requires_reply',
        'reply_approved_at',
        'replied_at',
        'reply_body',
        'detected_stage',
        'received_at',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'classification' => MessageClassification::class,
            'requires_reply' => 'boolean',
            'reply_approved_at' => 'datetime',
            'replied_at' => 'datetime',
            'received_at' => 'datetime',
            'read_at' => 'datetime',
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
}
