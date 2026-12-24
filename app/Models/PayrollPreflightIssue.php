<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * A preflight finding for a payroll run. W2-PAY-03 owns the checks.
 */
class PayrollPreflightIssue extends Model
{
    use HasFactory;

    public const SEVERITIES = ['error', 'warning'];

    protected $fillable = [
        'payroll_run_id',
        'employee_id',
        'entity_type',
        'entity_id',
        'code',
        'severity',
        'message_fa',
        'resolved_at',
        'acknowledged_by',
        'acknowledged_at',
        'acknowledgement_reason',
    ];

    protected function casts(): array
    {
        return [
            'entity_id' => 'integer',
            'resolved_at' => 'datetime',
            'acknowledged_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('company', function (Builder $builder): void {
            $companyId = Auth::user()?->company_id;

            if ($companyId === null) {
                return;
            }

            $builder->whereHas('run', function (Builder $query) use ($companyId): void {
                $query->withoutGlobalScopes()->where('company_id', $companyId);
            });
        });
    }

    public function run(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by');
    }

    public static function entityLabel(?string $type): string
    {
        return match ($type) {
            Employee::class => 'کارمند',
            PayPeriod::class => 'دورهٔ کارکرد',
            RulePack::class => 'بستهٔ قواعد',
            PayrollRun::class => 'دورهٔ حقوق',
            SalaryChange::class => 'تغییر مزد',
            default => 'موجودیت',
        };
    }
}
