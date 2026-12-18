<?php

namespace App\Models;

use App\Exceptions\Payroll\LockedPayrollRunImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

/**
 * One employee's payroll result inside a run.
 *
 * Items have no company_id column; tenant isolation is enforced through the
 * parent run, both for reads (global scope) and for writes (immutability).
 */
class PayrollItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'payroll_run_id',
        'employee_id',
        'contract_id',
        'gross_rial',
        'deduction_rial',
        'net_rial',
        'employer_cost_rial',
        'snapshot',
    ];

    protected function casts(): array
    {
        return [
            'gross_rial' => 'integer',
            'deduction_rial' => 'integer',
            'net_rial' => 'integer',
            'employer_cost_rial' => 'integer',
            'snapshot' => 'array',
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

        static::updating(function (PayrollItem $item): void {
            $item->guardParentRun();
        });

        static::deleting(function (PayrollItem $item): void {
            $item->guardParentRun();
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

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PayrollItemLine::class);
    }

    private function guardParentRun(): void
    {
        $status = PayrollRun::withoutGlobalScopes()
            ->whereKey($this->payroll_run_id)
            ->value('status');

        if (in_array($status, PayrollRun::IMMUTABLE_STATUSES, true)) {
            throw LockedPayrollRunImmutable::forItem($this);
        }
    }
}
