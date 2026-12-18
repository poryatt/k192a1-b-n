<?php

namespace App\Http\Requests\People;

use App\Models\Contract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreSalaryChangeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $contract = $this->route('contract');

        return $contract instanceof Contract
            && ($this->user()?->can('recordSalaryChange', $contract) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $contract = $this->route('contract');
        $contractId = $contract instanceof Contract ? $contract->id : null;

        return [
            'new_base_rial' => ['required', 'integer', 'min:0', 'max:9000000000000'],
            'effective_date' => [
                'required', 'date',
                Rule::unique('salary_changes', 'effective_date')
                    ->where(fn ($query) => $query
                        ->where('contract_id', $contractId)
                        ->whereDate('effective_date', (string) $this->input('effective_date'))),
            ],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'new_base_rial.required' => 'مزد پایهٔ جدید الزامی است.',
            'new_base_rial.integer' => 'مزد جدید باید عدد صحیح و به ریال باشد.',
            'new_base_rial.min' => 'مزد جدید نمی‌تواند منفی باشد.',
            'effective_date.required' => 'تاریخ اثر تغییر مزد الزامی است.',
            'effective_date.unique' => 'برای این قرارداد در این تاریخ قبلاً تغییر مزد ثبت شده است.',
            'reason.required' => 'دلیل تغییر مزد الزامی است.',
            'reason.min' => 'دلیل تغییر مزد را کامل‌تر بنویسید.',
        ];
    }
}
