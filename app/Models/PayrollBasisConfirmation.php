<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Immutable evidence of the legal-basis choices confirmed for one period.
 *
 * Only the transition from confirmed to superseded is permitted; a superseded
 * row is never edited or deleted so the audit trail stays reproducible.
 */
class PayrollBasisConfirmation extends Model
{
    use BelongsToCompany;

    public const STATUS_CONFIRMED = 'confirmed';

    public const STATUS_SUPERSEDED = 'superseded';

    protected $fillable = [
        'company_id',
        'pay_period_id',
        'rule_pack_id',
        'status',
        'basis_json',
        'snapshot_json',
        'confirmed_by',
        'confirmed_at',
        'superseded_at',
    ];

    protected function casts(): array
    {
        return [
            'basis_json' => 'array',
            'snapshot_json' => 'array',
            'confirmed_at' => 'datetime',
            'superseded_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (self $confirmation): void {
            $originalStatus = (string) $confirmation->getOriginal('status');
            $newStatus = (string) $confirmation->status;
            $dirty = array_keys($confirmation->getDirty());

            $allowed = ['status', 'superseded_at', 'updated_at'];

            if (
                $originalStatus !== self::STATUS_CONFIRMED
                || $newStatus !== self::STATUS_SUPERSEDED
                || $confirmation->superseded_at === null
                || array_diff($dirty, $allowed) !== []
            ) {
                throw new LogicException('تأیید مبناهای حقوق تغییرناپذیر است.');
            }
        });

        static::deleting(function (): void {
            throw new LogicException('تأیید مبناهای حقوق تغییرناپذیر است.');
        });
    }

    public function payPeriod(): BelongsTo
    {
        return $this->belongsTo(PayPeriod::class, 'pay_period_id');
    }

    public function rulePack(): BelongsTo
    {
        return $this->belongsTo(RulePack::class, 'rule_pack_id');
    }

    public function confirmer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }
}
