<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/**
 * A company holiday.
 *
 * Holidays are company calendar data, never a legal source. The synthetic
 * flag is shown in the UI so demo rows cannot be mistaken for official dates.
 */
class Holiday extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'holiday_date',
        'title_fa',
        'is_synthetic',
        'source_reference',
    ];

    protected function casts(): array
    {
        return [
            'holiday_date' => 'date',
            'is_synthetic' => 'boolean',
        ];
    }
}
