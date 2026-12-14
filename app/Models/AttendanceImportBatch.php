<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceImportBatch extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'pay_period_id',
        'imported_by',
        'original_name',
        'file_hash',
        'total_rows',
        'accepted_rows',
        'rejected_rows',
        'pending_rows',
        'errors_json',
    ];

    protected function casts(): array
    {
        return [
            'total_rows' => 'integer',
            'accepted_rows' => 'integer',
            'rejected_rows' => 'integer',
            'pending_rows' => 'integer',
            'errors_json' => 'array',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayPeriod::class, 'pay_period_id');
    }

    public function importer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'imported_by');
    }

    public function punches(): HasMany
    {
        return $this->hasMany(AttendancePunch::class, 'attendance_import_batch_id');
    }
}
