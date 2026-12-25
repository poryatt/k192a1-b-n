<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One frozen amount copied into a statutory filing; never recomputed.
 */
class StatutoryFilingLine extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'statutory_filing_id',
        'company_id',
        'employee_id',
        'month_jalali',
        'rule_key',
        'category',
        'amount_rial',
        'payroll_item_id',
        'payroll_item_line_id',
        'item_checksum',
    ];

    protected function casts(): array
    {
        return [
            'month_jalali' => 'integer',
            'amount_rial' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (): void {
            throw new LogicException(StatutoryFiling::IMMUTABLE_MESSAGE);
        });

        static::deleting(static function (): void {
            throw new LogicException(StatutoryFiling::IMMUTABLE_MESSAGE);
        });
    }

    public function filing(): BelongsTo
    {
        return $this->belongsTo(StatutoryFiling::class, 'statutory_filing_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }
}
