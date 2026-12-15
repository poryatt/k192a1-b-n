<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

/**
 * One weekday in a company's workweek.
 *
 * Persian weekday numbers: 0 = شنبه … 6 = جمعه. This mapping is explicit and
 * is never derived from a locale setting.
 */
class WorkweekDay extends Model
{
    use BelongsToCompany;

    public const PERSIAN_WEEKDAYS = [
        0 => 'شنبه',
        1 => 'یکشنبه',
        2 => 'دوشنبه',
        3 => 'سه‌شنبه',
        4 => 'چهارشنبه',
        5 => 'پنجشنبه',
        6 => 'جمعه',
    ];

    protected $fillable = [
        'company_id',
        'weekday',
        'is_working',
    ];

    protected function casts(): array
    {
        return [
            'weekday' => 'integer',
            'is_working' => 'boolean',
        ];
    }
}
