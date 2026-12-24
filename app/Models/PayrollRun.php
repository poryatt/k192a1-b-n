<?php

namespace App\Models;

use App\Exceptions\Payroll\LockedPayrollRunImmutable;
use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One payroll run for one company and one Jalali pay period.
 *
 * W2 produces synthetic runs only. Status transitions are owned by
 * App\Services\Payroll\PayrollRunService (W2-PAY-05); this model only enforces
 * that an approved, locked or voided run can never be edited or deleted.
 */
class PayrollRun extends Model
{
    use BelongsToCompany, HasFactory;

    public const STATUSES = [
        'draft',
        'preflight_failed',
        'calculated',
        'reviewed',
        'approved',
        'locked',
        'void',
    ];

    public const ACTIVE_STATUSES = [
        'draft',
        'preflight_failed',
        'calculated',
        'reviewed',
        'approved',
        'locked',
    ];

    public const IMMUTABLE_STATUSES = ['approved', 'locked', 'void'];

    /**
     * Checksum, active key, calculation timestamps and approval fields are
     * intentionally absent: services set them explicitly, never through mass
     * assignment.
     */
    protected $fillable = [
        'company_id',
        'pay_period_id',
        'run_no',
        'version',
        'rule_pack_id',
        'status',
        'is_synthetic',
        'supersedes_run_id',
    ];

    protected function casts(): array
    {
        return [
            'run_no' => 'integer',
            'version' => 'integer',
            'is_synthetic' => 'boolean',
            'calculated_at' => 'datetime',
            'reviewed_at' => 'datetime',
            'approved_at' => 'datetime',
            'locked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (PayrollRun $run): void {
            $original = (string) $run->getOriginal('status');

            if (! in_array($original, self::IMMUTABLE_STATUSES, true)) {
                return;
            }

            // Approved runs may only become locked; locked runs may only
            // record their successor (and release the active slot); voided
            // runs accept no change at all.
            $allowed = match ($original) {
                'approved' => ['status', 'locked_at', 'version'],
                'locked' => ['superseded_by_run_id', 'active_key', 'version'],
                default => [],
            };

            $dirty = array_keys($run->getDirty());

            if (array_diff($dirty, $allowed) !== []) {
                throw LockedPayrollRunImmutable::forRun($run);
            }

            if ($original === 'approved') {
                if (
                    $dirty !== []
                    && (
                        ! in_array('status', $dirty, true)
                        || $run->status !== 'locked'
                    )
                ) {
                    throw LockedPayrollRunImmutable::forRun($run);
                }

                return;
            }

            if ($dirty !== []) {
                if (
                    (! in_array('active_key', $dirty, true)
                        && ! in_array('superseded_by_run_id', $dirty, true))
                    || (in_array('active_key', $dirty, true) && $run->active_key !== null)
                    || (in_array('superseded_by_run_id', $dirty, true)
                        && $run->getOriginal('superseded_by_run_id') !== null)
                ) {
                    throw LockedPayrollRunImmutable::forRun($run);
                }
            }
        });

        static::deleting(function (PayrollRun $run): void {
            if ($run->isImmutable()) {
                throw LockedPayrollRunImmutable::forRun($run);
            }
        });
    }

    public function isImmutable(): bool
    {
        $status = (string) ($this->getOriginal('status') ?? $this->status);

        return in_array($status, self::IMMUTABLE_STATUSES, true);
    }

    public function isLocked(): bool
    {
        return $this->status === 'locked';
    }

    public function payPeriod(): BelongsTo
    {
        return $this->belongsTo(PayPeriod::class, 'pay_period_id');
    }

    public function rulePack(): BelongsTo
    {
        return $this->belongsTo(RulePack::class, 'rule_pack_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function preflightIssues(): HasMany
    {
        return $this->hasMany(PayrollPreflightIssue::class);
    }

    public function supersedes(): BelongsTo
    {
        return $this->belongsTo(self::class, 'supersedes_run_id');
    }

    public function supersededBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'superseded_by_run_id');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
