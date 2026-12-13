<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Append-only audit trail. Never expose an update or delete path.
 */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'company_id',
        'user_id',
        'action',
        'entity_type',
        'entity_id',
        'before_json',
        'after_json',
        'reason',
        'request_id',
        'ip',
    ];

    protected function casts(): array
    {
        return [
            'before_json' => 'array',
            'after_json' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    public static function record(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?int $companyId = null,
        ?array $before = null,
        ?array $after = null,
        ?string $reason = null,
    ): self {
        $request = request();

        return self::create([
            'company_id' => $companyId ?? auth()->user()?->company_id,
            'user_id' => auth()->id(),
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before_json' => $before,
            'after_json' => $after,
            'reason' => $reason,
            'request_id' => $request?->header('X-Request-Id'),
            'ip' => $request?->ip(),
        ]);
    }
}
