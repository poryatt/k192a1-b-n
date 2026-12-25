<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One append-only movement in an employee's leave balance.
 *
 * Amounts are signed hundredths of a day. Corrections are new rows.
 */
class LeaveBalanceEntry extends Model
{
    use BelongsToCompany;

    public const ACCRUAL = 'accrual';

    public const USAGE = 'usage';

    public const REVERSAL = 'reversal';

    public const ADJUSTMENT = 'adjustment';

    /** @var list<string> */
    public const TYPES = [self::ACCRUAL, self::USAGE, self::REVERSAL, self::ADJUSTMENT];

    private const APPEND_ONLY_MESSAGE = 'دفتر ماندهٔ مرخصی فقط افزودنی است و قابل ویرایش یا حذف نیست.';

    protected $fillable = [
        'company_id',
        'employee_id',
        'leave_type_id',
        'entry_type',
        'days_x100',
        'rule_key',
        'dedupe_key',
        'reason',
        'leave_entry_id',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'employee_id' => 'integer',
            'leave_type_id' => 'integer',
            'days_x100' => 'integer',
            'leave_entry_id' => 'integer',
            'created_by' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static fn () => throw new LogicException(self::APPEND_ONLY_MESSAGE));
        static::deleting(static fn () => throw new LogicException(self::APPEND_ONLY_MESSAGE));
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function leaveEntry(): BelongsTo
    {
        return $this->belongsTo(LeaveEntry::class);
    }
}
