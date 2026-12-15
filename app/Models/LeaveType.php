<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Company-defined leave type.
 *
 * paid/unpaid is user-entered configuration, never a statutory assumption.
 */
class LeaveType extends Model
{
    use BelongsToCompany;

    public const PAID = 'paid';

    public const UNPAID = 'unpaid';

    public const UNSPECIFIED = 'unspecified';

    /** @var list<string> */
    public const PAID_STATUSES = [self::PAID, self::UNPAID, self::UNSPECIFIED];

    protected $fillable = [
        'company_id',
        'name_fa',
        'code',
        'paid_status',
        'requires_approval',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'requires_approval' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function entries(): HasMany
    {
        return $this->hasMany(LeaveEntry::class, 'leave_type_id');
    }
}
