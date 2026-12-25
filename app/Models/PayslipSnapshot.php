<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Policies\PayslipPolicy;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Immutable frozen evidence of one employee's payslip inside an
 * approved/locked payroll run.
 */
#[UsePolicy(PayslipPolicy::class)]
class PayslipSnapshot extends Model
{
    use BelongsToCompany;

    private const IMMUTABLE_MESSAGE = 'رونوشت فیش حقوقی تغییرناپذیر است و قابل ویرایش یا حذف نیست.';

    protected $fillable = [
        'company_id',
        'payroll_run_id',
        'payroll_item_id',
        'pay_period_id',
        'employee_id',
        'snapshot_json',
        'generated_by',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'snapshot_json' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (): void {
            throw new LogicException(self::IMMUTABLE_MESSAGE);
        });

        static::deleting(static function (): void {
            throw new LogicException(self::IMMUTABLE_MESSAGE);
        });
    }

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }

    public function payrollItem(): BelongsTo
    {
        return $this->belongsTo(PayrollItem::class, 'payroll_item_id');
    }

    public function payPeriod(): BelongsTo
    {
        return $this->belongsTo(PayPeriod::class, 'pay_period_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
