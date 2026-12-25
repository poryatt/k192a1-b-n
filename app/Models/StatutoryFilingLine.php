<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * One frozen filing line copied from a locked payroll item line, or one
 * monthly aggregate inside an annual filing.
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
            'employee_id' => 'integer',
            'month_jalali' => 'integer',
            'amount_rial' => 'integer',
            'payroll_item_id' => 'integer',
            'payroll_item_line_id' => 'integer',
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
