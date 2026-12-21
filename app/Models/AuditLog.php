<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'actor',
        'action',
        'entity_type',
        'entity_id',
        'description',
        'context',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'context' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function record(
        ?int $userId,
        string $actor,
        string $action,
        string $description,
        ?string $entityType = null,
        ?int $entityId = null,
        array $context = []
    ): self {
        return self::create([
            'user_id' => $userId,
            'actor' => $actor,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'description' => $description,
            'context' => $context ?: null,
            'created_at' => now(),
        ]);
    }
}
