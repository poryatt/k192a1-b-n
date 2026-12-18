<?php

namespace App\Http\Requests\People;

use App\Models\Contract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreContractRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('contracts.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company_id;

        return [
            'contract_no' => [
                'required', 'string', 'max:40',
                Rule::unique('contracts', 'contract_no')->where('company_id', $companyId),
            ],
            'type' => ['required', Rule::in(Contract::TYPES)],
            'start_date' => ['required', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'base_salary_rial' => ['required', 'integer', 'min:0', 'max:9000000000000'],
            'status' => ['required', Rule::in(Contract::STATUSES)],
            'signed_at' => ['nullable', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'contract_no.required' => 'شمارهٔ قرارداد الزامی است.',
            'contract_no.unique' => 'این شمارهٔ قرارداد در شرکت شما ثبت شده است.',
            'type.required' => 'نوع قرارداد الزامی است.',
            'type.in' => 'نوع قرارداد معتبر نیست.',
            'start_date.required' => 'تاریخ شروع قرارداد الزامی است.',
            'end_date.after_or_equal' => 'تاریخ پایان قرارداد نمی‌تواند قبل از تاریخ شروع باشد.',
            'base_salary_rial.required' => 'مزد پایهٔ قرارداد الزامی است.',
            'base_salary_rial.integer' => 'مزد پایه باید عدد صحیح و به ریال باشد.',
            'base_salary_rial.min' => 'مزد پایه نمی‌تواند منفی باشد.',
            'status.required' => 'وضعیت قرارداد الزامی است.',
            'status.in' => 'وضعیت قرارداد معتبر نیست.',
        ];
    }
}
