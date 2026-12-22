<?php

namespace App\Models;

use App\Http\Middleware\AssignRequestContext;
use App\Models\Concerns\BelongsToCompany;
use App\Support\Audit\AuditMap;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * Append-only audit trail. Never expose an update or delete path.
 */
class AuditLog extends Model
{
    use BelongsToCompany;

    public const UPDATED_AT = null;

    public const REDACTED = '***';

    protected $fillable = [
        'company_id',
        'user_id',
        'actor_role',
        'action',
        'entity_type',
        'entity_id',
        'before_json',
        'after_json',
        'reason',
        'request_id',
        'ip',
        'user_agent',
    ];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $log): void {
            throw new LogicException('گزارش رویدادها فقط‌افزودنی است و قابل ویرایش نیست.');
        });

        static::deleting(function (self $log): void {
            throw new LogicException('گزارش رویدادها فقط‌افزودنی است و قابل حذف نیست.');
        });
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
        $user = auth()->user();
        $actorRole = $user?->getRoleNames()->first();
        $userAgent = $request?->userAgent();
        $userAgent = is_string($userAgent) && $userAgent !== ''
            ? mb_substr($userAgent, 0, 255)
            : null;

        return self::create([
            'company_id' => $companyId ?? $user?->company_id,
            'user_id' => $user?->id,
            'actor_role' => is_string($actorRole) ? $actorRole : null,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'before_json' => $before === null ? null : self::redactPayload($before),
            'after_json' => $after === null ? null : self::redactPayload($after),
            'reason' => $reason,
            'request_id' => AssignRequestContext::correlationId($request),
            'ip' => $request?->ip(),
            'user_agent' => $userAgent,
        ]);
    }

    /**
     * Recursively replace sensitive keys with a fixed mask.
     */
    public static function redactPayload(mixed $payload): mixed
    {
        if (! is_array($payload)) {
            return $payload;
        }

        $sensitive = array_map(
            static fn (mixed $key): string => strtolower((string) $key),
            AuditMap::all()['sensitive'] ?? [],
        );

        $redact = static function (array $data) use (&$redact, $sensitive): array {
            $result = [];

            foreach ($data as $key => $value) {
                if (is_string($key) && in_array(strtolower($key), $sensitive, true)) {
                    $result[$key] = self::REDACTED;
                } elseif (is_array($value)) {
                    $result[$key] = $redact($value);
                } else {
                    $result[$key] = $value;
                }
            }

            return $result;
        };

        return $redact($payload);
    }

    /**
     * @return Attribute<?array<string, mixed>, mixed>
     */
    protected function beforeJson(): Attribute
    {
        return Attribute::make(
            get: static function (mixed $value): ?array {
                if ($value === null) {
                    return null;
                }

                $decoded = is_string($value) ? json_decode($value, true) : $value;

                return is_array($decoded) ? self::redactPayload($decoded) : null;
            },
            set: static function (mixed $value): ?string {
                if ($value === null) {
                    return null;
                }

                if (is_string($value)) {
                    $decoded = json_decode($value, true);
                    if (is_array($decoded)) {
                        $value = $decoded;
                    }
                }

                return json_encode(self::redactPayload($value), JSON_UNESCAPED_UNICODE);
            },
        );
    }

    /**
     * @return Attribute<?array<string, mixed>, mixed>
     */
    protected function afterJson(): Attribute
    {
        return Attribute::make(
            get: static function (mixed $value): ?array {
                if ($value === null) {
                    return null;
                }

                $decoded = is_string($value) ? json_decode($value, true) : $value;

                return is_array($decoded) ? self::redactPayload($decoded) : null;
            },
            set: static function (mixed $value): ?string {
                if ($value === null) {
                    return null;
                }

                if (is_string($value)) {
                    $decoded = json_decode($value, true);
                    if (is_array($decoded)) {
                        $value = $decoded;
                    }
                }

                return json_encode(self::redactPayload($value), JSON_UNESCAPED_UNICODE);
            },
        );
    }
}
