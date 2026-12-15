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
        'code',
        'severity',
        'message_fa',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'resolved_at' => 'datetime',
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
}
