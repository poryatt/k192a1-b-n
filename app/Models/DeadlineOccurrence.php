<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One statutory due date for a pay period. The date comes from a rule pack.
 * No penalty amount may be stored until penalty rules are owner-approved.
 */
class DeadlineOccurrence extends Model
{
    use BelongsToCompany;

    public const KINDS = ['insurance', 'tax'];

    public const STATUSES = ['pending', 'completed'];

    public const PENALTY_NOTE = 'قواعد جریمه تأییدنشده — مبلغی محاسبه نمی‌شود.';

    public const PENALTY_GUARD_MESSAGE = 'محاسبهٔ جریمه تا تأیید قواعد جریمه مجاز نیست.';

    protected $fillable = [
        'company_id',
        'pay_period_id',
        'kind',
        'rule_key',
        'label_fa',
        'due_date',
        'period_end_date',
        'status',
        'completed_by',
        'completed_at',
        'completion_note',
        'resolved_rule_pack_id',
        'penalty_note',
    ];

    protected function casts(): array
    {
        return [
            'due_date' => 'date',
            'period_end_date' => 'date',
            'completed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $occurrence): void {
            if ($occurrence->penalty_amount_rial !== null) {
                throw new LogicException(self::PENALTY_GUARD_MESSAGE);
            }
        });
    }

    public function payPeriod(): BelongsTo
    {
        return $this->belongsTo(PayPeriod::class);
    }

    public function rulePack(): BelongsTo
    {
        return $this->belongsTo(RulePack::class, 'resolved_rule_pack_id');
    }

    public function completer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /** Compares calendar days in the company timezone; never persisted. */
    public function isOverdue(?CarbonInterface $today = null): bool
    {
        $today ??= now($this->company?->timezone ?? config('app.timezone'));

        return $this->status === 'pending'
            && $this->due_date->toDateString() < $today->toDateString();
    }
}
