<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Bearer credential of one attendance device. Only the SHA-256 hash is stored.
 */
class AttendanceDeviceToken extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'name',
        'token_hash',
        'token_prefix',
        'last_used_at',
        'expires_at',
        'revoked_at',
        'issued_by',
    ];

    protected $hidden = ['token_hash'];

    protected function casts(): array
    {
        return [
            'last_used_at' => 'datetime',
            'expires_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function isUsable(?CarbonInterface $now = null): bool
    {
        return $this->revoked_at === null
            && ($this->expires_at === null || $this->expires_at->greaterThan($now ?? now()));
    }
}
