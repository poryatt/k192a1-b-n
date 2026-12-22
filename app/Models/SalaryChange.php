<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class SalaryChange extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'employee_id',
        'contract_id',
        'old_base_rial',
        'new_base_rial',
        'effective_date',
        'reason',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'old_base_rial' => 'integer',
            'new_base_rial' => 'integer',
            'effective_date' => 'date',
            'approved_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (SalaryChange $change): void {
            if ($change->approved_by === null || $change->approved_at === null) {
                throw new LogicException('هر تغییر مزد باید تأییدکننده و زمان تأیید داشته باشد.');
            }

            $reason = $change->reason;

            if (! is_string($reason) || trim($reason) === '') {
                throw new LogicException('دلیل تغییر مزد الزامی است.');
            }

            foreach (['company_id', 'employee_id', 'contract_id', 'old_base_rial', 'new_base_rial', 'approved_by'] as $field) {
                if ((int) $change->getAttribute($field) <= 0) {
                    throw new LogicException('مقادیر تغییر مزد باید معتبر و مثبت باشند.');
                }
            }

            if ($change->effective_date === null) {
                throw new LogicException('تاریخ اثر تغییر مزد الزامی است.');
            }
        });

        static::updating(function (SalaryChange $change): void {
            throw new LogicException('تاریخچهٔ تغییر مزد فقط‌افزودنی است و قابل ویرایش نیست.');
        });

        static::deleting(function (SalaryChange $change): void {
            throw new LogicException('تاریخچهٔ تغییر مزد فقط‌افزودنی است و قابل حذف نیست.');
        });
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
