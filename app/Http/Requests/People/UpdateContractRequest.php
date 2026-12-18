<?php

namespace App\Http\Requests\People;

use App\Models\Contract;
use Illuminate\Validation\Rule;

class UpdateContractRequest extends StoreContractRequest
{
    public function authorize(): bool
    {
        $contract = $this->route('contract');

        return $contract instanceof Contract
            && ($this->user()?->can('update', $contract) ?? false);
    }

    /**
     * Base salary is never edited through the contract form; salary changes go
     * through the approved, effective-dated salary-change workflow.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $contract = $this->route('contract');

        $rules['contract_no'] = [
            'required', 'string', 'max:40',
            Rule::unique('contracts', 'contract_no')
                ->where('company_id', $this->user()?->company_id)
                ->ignore($contract?->id),
        ];

        unset($rules['base_salary_rial']);

        return $rules;
    }
}
