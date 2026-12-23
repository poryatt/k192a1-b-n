<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Append-only accepted-day correction. The latest correction is applied to the
 * derived attendance day; earlier rows are never updated or deleted.
 */
class AttendanceDayCorrection extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'employee_id',
        'work_date',
        'first_in_at',
        'last_out_at',
        'reason',
        'corrected_by',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $correction): void {
            throw new LogicException('اصلاح روز کارکرد فقط افزودنی است و قابل ویرایش یا حذف نیست.');
        });

        static::deleting(function (self $correction): void {
            throw new LogicException('اصلاح روز کارکرد فقط افزودنی است و قابل ویرایش یا حذف نیست.');
        });
    }

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'first_in_at' => 'datetime',
            'last_out_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function corrector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'corrected_by');
    }
}
