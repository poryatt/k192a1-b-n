<?php

namespace App\Services\Attendance;

use App\Models\AttendanceDeviceToken;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Issues, verifies and revokes device tokens. The plain token is returned once
 * by issue() and is never stored, logged or audited.
 */
class DeviceTokenService
{
    public const NAME_MAX = 120;

    public const NAME_MESSAGE = 'نام دستگاه الزامی است و حداکثر ۱۲۰ نویسه است.';

    private const PATTERN = '/\Akdt_[0-9a-f]{64}\z/';

    /**
     * @return array{token: string, id: int, prefix: string, expires_at: ?string}
     */
    public function issue(Company $company, string $name, ?int $expiresInDays = null, ?User $actor = null): array
    {
        $name = trim($name);

        if ($name === '' || mb_strlen($name) > self::NAME_MAX) {
            throw ValidationException::withMessages(['name' => self::NAME_MESSAGE]);
        }

        $plainToken = 'kdt_'.bin2hex(random_bytes(32));

        $token = DB::transaction(function () use ($company, $name, $expiresInDays, $actor, $plainToken): AttendanceDeviceToken {
            $company = Company::query()->findOrFail($company->id);

            $token = AttendanceDeviceToken::create([
                'company_id' => $company->id,
                'name' => $name,
                'token_hash' => hash('sha256', $plainToken),
                'token_prefix' => substr($plainToken, 0, 12),
                'expires_at' => $expiresInDays === null ? null : now()->addDays($expiresInDays),
                'issued_by' => $actor?->id,
            ]);

            AuditLog::record(
                action: 'attendance_device.token_issued',
                entityType: AttendanceDeviceToken::class,
                entityId: $token->id,
                companyId: $company->id,
                after: [
                    'token_id' => $token->id,
                    'token_prefix' => $token->token_prefix,
                    'company_id' => $company->id,
                    'expires_at' => $token->expires_at?->toIso8601String(),
                ],
            );

            return $token;
        });

        return [
            'token' => $plainToken,
            'id' => $token->id,
            'prefix' => $token->token_prefix,
            'expires_at' => $token->expires_at?->toIso8601String(),
        ];
    }

    public function verify(string $plainToken): ?AttendanceDeviceToken
    {
        if (preg_match(self::PATTERN, $plainToken) !== 1) {
            return null;
        }

        $token = AttendanceDeviceToken::withoutGlobalScopes()
            ->where('token_hash', hash('sha256', $plainToken))
            ->first();

        if ($token === null || ! $token->isUsable()) {
            return null;
        }

        $companyIsActive = Company::query()
            ->whereKey($token->company_id)
            ->where('status', 'active')
            ->exists();

        if (! $companyIsActive) {
            return null;
        }

        // Single-column write: usage tracking must not touch updated_at or the audit trail.
        $now = now();
        AttendanceDeviceToken::withoutGlobalScopes()
            ->whereKey($token->id)
            ->toBase()
            ->update(['last_used_at' => $now]);
        $token->last_used_at = $now;
        $token->syncOriginalAttribute('last_used_at');

        return $token;
    }

    public function revoke(AttendanceDeviceToken $token, ?User $actor = null): AttendanceDeviceToken
    {
        return DB::transaction(function () use ($token): AttendanceDeviceToken {
            $locked = AttendanceDeviceToken::withoutGlobalScopes()
                ->where('company_id', $token->company_id)
                ->lockForUpdate()
                ->findOrFail($token->id);

            if ($locked->revoked_at !== null) {
                return $locked;
            }

            $locked->update(['revoked_at' => now()]);

            AuditLog::record(
                action: 'attendance_device.token_revoked',
                entityType: AttendanceDeviceToken::class,
                entityId: $locked->id,
                companyId: $locked->company_id,
                after: [
                    'token_id' => $locked->id,
                    'token_prefix' => $locked->token_prefix,
                ],
            );

            return $locked;
        });
    }
}
