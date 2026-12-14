<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AllowanceType extends Model
{
    use BelongsToCompany, HasFactory;

    /**
     * `formula` is reserved by the report but is deliberately not implemented;
     * the request layer rejects it with an explicit message.
     */
    public const CALC_TYPES = ['fixed', 'percent'];

    protected $fillable = [
        'company_id',
        'code',
        'name',
        'calc_type',
        'taxable',
        'insurable',
        'effective_from',
        'effective_to',
        'source_note',
    ];

    protected function casts(): array
    {
        return [
            'taxable' => 'boolean',
            'insurable' => 'boolean',
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }

    public function contractAllowances(): HasMany
    {
        return $this->hasMany(ContractAllowance::class);
    }
}
