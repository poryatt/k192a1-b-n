<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceImportPreview extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'pay_period_id',
        'user_id',
        'original_name',
        'stored_path',
        'file_hash',
        'headers_json',
        'mapping_json',
        'sample_rows_json',
        'row_errors_json',
        'total_rows',
        'error_count',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'headers_json' => 'array',
            'mapping_json' => 'array',
            'sample_rows_json' => 'array',
            'row_errors_json' => 'array',
            'total_rows' => 'integer',
            'error_count' => 'integer',
            'expires_at' => 'datetime',
        ];
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayPeriod::class, 'pay_period_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }
}
