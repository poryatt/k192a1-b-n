<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A persisted in-app notice for one user of one company.
 */
class Notification extends Model
{
    use BelongsToCompany;

    protected $fillable = [
        'company_id',
        'user_id',
        'permission',
        'deadline_occurrence_id',
        'type',
        'dedupe_key',
        'title_fa',
        'body_fa',
        'data_json',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'data_json' => 'array',
            'read_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function deadlineOccurrence(): BelongsTo
    {
        return $this->belongsTo(DeadlineOccurrence::class);
    }
}
