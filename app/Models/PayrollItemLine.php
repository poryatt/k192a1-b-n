<?php

namespace App\Models;

use App\Exceptions\Payroll\LockedPayrollRunImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

/**
 * One deterministic calculation line inside a payroll item.
 *
 * The rule key and the amount are data; no legal rate lives in PHP.
 */
class PayrollItemLine extends Model
{
    use HasFactory;

    public const CATEGORIES = ['earning', 'deduction', 'employer_cost', 'statutory', 'employer_statutory'];

    protected $fillable = [
        'payroll_item_id',
        'rule_key',
        'category',
        'amount_rial',
        'basis',
        'rule_value_id',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'amount_rial' => 'integer',
            'basis' => 'array',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::addGlobalScope('company', function (Builder $builder): void {
            $companyId = Auth::user()?->company_id;

            if ($companyId === null) {
                return;
            }

            $builder->whereHas('item.run', function (Builder $query) use ($companyId): void {
                $query->withoutGlobalScopes()->where('company_id', $companyId);
            });
        });

        static::saving(function (PayrollItemLine $line): void {
            $line->guardParentRun();
        });

        static::updating(function (PayrollItemLine $line): void {
            $line->guardParentRun();
        });

        static::deleting(function (PayrollItemLine $line): void {
            $line->guardParentRun();
        });
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(PayrollItem::class, 'payroll_item_id');
    }

    public function ruleValue(): BelongsTo
    {
        return $this->belongsTo(RuleValue::class);
    }

    private function guardParentRun(): void
    {
        $runId = PayrollItem::withoutGlobalScopes()
            ->whereKey($this->payroll_item_id)
            ->value('payroll_run_id');

        $status = $runId === null
            ? null
            : PayrollRun::withoutGlobalScopes()->whereKey($runId)->value('status');

        if (in_array($status, PayrollRun::IMMUTABLE_STATUSES, true)) {
            throw LockedPayrollRunImmutable::forLine($this);
        }
    }
}
