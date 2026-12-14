<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ContractAllowance extends Model
{
    use BelongsToCompany, HasFactory;

    protected $fillable = [
        'company_id',
        'contract_id',
        'allowance_type_id',
        'amount_rial',
        'percent',
        'effective_from',
        'effective_to',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'amount_rial' => 'integer',
            'percent' => 'decimal:2',
            'effective_from' => 'date',
            'effective_to' => 'date',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public function allowanceType(): BelongsTo
    {
        return $this->belongsTo(AllowanceType::class);
    }

    /**
     * Human-readable value that respects the allowance type's calculation mode.
     */
    public function valueLabel(): string
    {
        if ($this->amount_rial !== null) {
            return number_format($this->amount_rial).' ریال';
        }

        if ($this->percent !== null) {
            return rtrim(rtrim((string) $this->percent, '0'), '.').'٪';
        }

        return '—';
    }
}
