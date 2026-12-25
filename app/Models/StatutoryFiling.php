<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use LogicException;

/**
 * Immutable, versioned statutory filing built from one locked payroll run.
 * Regeneration always creates a new version.
 */
class StatutoryFiling extends Model
{
    use BelongsToCompany;

    public const KINDS = ['insurance', 'tax_monthly', 'tax_annual'];

    public const MAPPING_LABEL = 'نگاشت قابل‌تنظیم — تأییدنشده';

    public const IMMUTABLE_MESSAGE = 'گزارش حقوقی و خطوط آن تغییرناپذیر است و قابل ویرایش یا حذف نیست.';

    /** The snapshot checksum is set by the service only, never mass assigned. */
    protected $fillable = [
        'company_id',
        'payroll_run_id',
        'kind',
        'year_jalali',
        'month_jalali',
        'version',
        'status',
        'total_rial',
        'line_count',
        'employee_count',
        'error_count',
        'column_map_json',
        'source_filing_ids_json',
        'mapping_label',
        'generated_by',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'year_jalali' => 'integer',
            'month_jalali' => 'integer',
            'version' => 'integer',
            'total_rial' => 'integer',
            'line_count' => 'integer',
            'employee_count' => 'integer',
            'error_count' => 'integer',
            'column_map_json' => 'array',
            'source_filing_ids_json' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (): void {
            throw new LogicException(self::IMMUTABLE_MESSAGE);
        });

        static::deleting(static function (): void {
            throw new LogicException(self::IMMUTABLE_MESSAGE);
        });
    }

    public function payrollRun(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(StatutoryFilingLine::class);
    }

    public function errors(): HasMany
    {
        return $this->hasMany(FilingError::class);
    }

    public function generator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'generated_by');
    }
}
