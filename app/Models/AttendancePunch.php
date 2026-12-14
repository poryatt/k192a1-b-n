<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendancePunch extends Model
{
    use BelongsToCompany, HasFactory;

    public const STATUSES = ['accepted', 'pending', 'excluded'];

    protected $fillable = [
        'company_id',
        'attendance_import_batch_id',
        'employee_id',
        'employee_no_raw',
        'work_date',
        'punch_at',
        'direction',
        'source_hash',
        'status',
        'row_number',
        'resolved_by',
        'resolved_at',
        'resolution_reason',
    ];

    protected function casts(): array
    {
        return [
            'work_date' => 'date',
            'punch_at' => 'datetime',
            'resolved_at' => 'datetime',
            'row_number' => 'integer',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(AttendanceImportBatch::class, 'attendance_import_batch_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }
}
