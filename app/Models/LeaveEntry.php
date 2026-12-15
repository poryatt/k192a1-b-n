<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A leave request/entry for one employee.
 *
 * Dates are stored canonically (Gregorian Y-m-d); Jalali is presentation only.
 * Working days are computed at entry time from the company workweek/holidays.
 */
class LeaveEntry extends Model
{
    use BelongsToCompany;

    public const PENDING = 'pending';

    public const APPROVED = 'approved';

    public const REJECTED = 'rejected';

    public const CANCELLED = 'cancelled';

    /** @var list<string> */
    public const STATUSES = [self::PENDING, self::APPROVED, self::REJECTED, self::CANCELLED];

    /** @var list<string> */
    public const BLOCKING_STATUSES = [self::PENDING, self::APPROVED];

    protected $fillable = [
        'company_id',
        'employee_id',
        'leave_type_id',
        'starts_on',
        'ends_on',
        'working_days',
        'status',
        'reason',
        'decided_by',
        'decided_at',
    ];

    protected function casts(): array
    {
        return [
            'employee_id' => 'integer',
            'leave_type_id' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'working_days' => 'integer',
            'decided_by' => 'integer',
            'decided_at' => 'datetime',
        ];
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function leaveType(): BelongsTo
    {
        return $this->belongsTo(LeaveType::class);
    }

    public function decidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }
}
