<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Append-only identity finding of a filing. Messages never contain PII.
 */
class FilingError extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'statutory_filing_id',
        'company_id',
        'employee_id',
        'code',
        'severity',
        'field',
        'message_fa',
    ];

    protected function casts(): array
    {
        return [
            'employee_id' => 'integer',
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
