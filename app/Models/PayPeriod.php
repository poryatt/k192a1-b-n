<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Support\Jalali;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayPeriod extends Model
{
    use BelongsToCompany, HasFactory;

    public const STATUSES = ['open', 'closed'];

    protected $fillable = [
        'company_id',
        'year_jalali',
        'month_jalali',
        'start_date',
        'end_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'year_jalali' => 'integer',
            'month_jalali' => 'integer',
            'start_date' => 'date',
            'end_date' => 'date',
        ];
    }

    public function batches(): HasMany
    {
        return $this->hasMany(AttendanceImportBatch::class, 'pay_period_id');
    }

    public function label(): string
    {
        return Jalali::monthLabel($this->year_jalali, $this->month_jalali);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }
}
