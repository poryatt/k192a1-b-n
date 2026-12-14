<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceDay extends Model
{
    use BelongsToCompany, HasFactory;

    public const STATUSES = ['complete', 'incomplete'];

    protected $fillable = [
        'company_id',
        'employee_id',
        'work_date',
        'first_in_at',
        'last_out_at',
        'punch_count',
        'status',
        'attendance_day_correction_id',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'first_in_at' => 'datetime',
            'last_out_at' => 'datetime',
            'punch_count' => 'integer',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function correction(): BelongsTo
    {
        return $this->belongsTo(AttendanceDayCorrection::class, 'attendance_day_correction_id');
    }

    public function isCorrected(): bool
    {
        return $this->attendance_day_correction_id !== null;
    }
}
