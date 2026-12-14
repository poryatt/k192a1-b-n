<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Contract extends Model
{
    use BelongsToCompany, HasFactory;

    public const TYPES = ['permanent', 'fixed_term', 'project', 'part_time'];

    public const STATUSES = ['draft', 'active', 'ended', 'cancelled'];

    public const TYPE_LABELS = [
        'permanent' => 'دائم',
        'fixed_term' => 'مدت‌مشخص',
        'project' => 'پروژه‌ای',
        'part_time' => 'پاره‌وقت',
    ];

    public const STATUS_LABELS = [
        'draft' => 'پیش‌نویس',
        'active' => 'فعال',
        'ended' => 'پایان‌یافته',
        'cancelled' => 'لغوشده',
        'current' => 'جاری',
        'upcoming' => 'آتی',
        'expired' => 'منقضی',
    ];

    protected $fillable = [
        'company_id',
        'employee_id',
        'contract_no',
        'type',
        'start_date',
        'end_date',
        'base_salary_rial',
        'status',
        'signed_at',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'signed_at' => 'date',
            'base_salary_rial' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function allowances(): HasMany
    {
        return $this->hasMany(ContractAllowance::class);
    }

    public function salaryChanges(): HasMany
    {
        return $this->hasMany(SalaryChange::class);
    }

    /**
     * Contractual base salary effective on a date: the latest approved change on
     * or before that date, otherwise the contract's original base. History is
     * never rewritten when the current salary changes.
     */
    public function baseSalaryOn(?CarbonInterface $date = null): int
    {
        $on = ($date ?? now())->toDateString();

        if ($this->relationLoaded('salaryChanges')) {
            $change = $this->salaryChanges
                ->filter(fn (SalaryChange $change): bool => $change->effective_date->toDateString() <= $on)
                ->sortByDesc(fn (SalaryChange $change): string => $change->effective_date->toDateString().'-'.str_pad((string) $change->id, 12, '0', STR_PAD_LEFT))
                ->first();
        } else {
            $change = $this->salaryChanges()
                ->whereDate('effective_date', '<=', $on)
                ->orderByDesc('effective_date')
                ->orderByDesc('id')
                ->first();
        }

        return (int) ($change?->new_base_rial ?? $this->base_salary_rial);
    }

    /**
     * Display-only status derived from the stored status and the date range.
     */
    public function displayStatus(): string
    {
        if (in_array($this->status, ['draft', 'cancelled'], true)) {
            return $this->status;
        }

        $today = now()->startOfDay();

        if ($this->start_date !== null && $this->start_date->greaterThan($today)) {
            return 'upcoming';
        }

        if ($this->end_date !== null && $this->end_date->lessThan($today)) {
            return 'expired';
        }

        return 'current';
    }
}
