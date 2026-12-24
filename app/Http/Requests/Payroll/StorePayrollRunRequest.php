<?php

namespace App\Http\Requests\Payroll;

use App\Models\PayrollRun;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePayrollRunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', PayrollRun::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company_id;

        return [
            'pay_period_id' => [
                'required',
                'integer',
                Rule::exists('pay_periods', 'id')->where(
                    static fn ($query) => $query->where('company_id', $companyId),
                ),
            ],
            'supersedes_run_id' => [
                'nullable',
                'integer',
                Rule::exists('payroll_runs', 'id')->where(
                    static fn ($query) => $query->where('company_id', $companyId),
                ),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'pay_period_id.required' => 'دورهٔ کارکرد را انتخاب کنید.',
            'pay_period_id.integer' => 'شناسهٔ دورهٔ کارکرد معتبر نیست.',
            'pay_period_id.exists' => 'دورهٔ کارکرد انتخاب‌شده در این شرکت وجود ندارد.',
            'supersedes_run_id.integer' => 'شناسهٔ دورهٔ حقوق جایگزین‌شونده معتبر نیست.',
            'supersedes_run_id.exists' => 'دورهٔ حقوق جایگزین‌شونده در این شرکت وجود ندارد.',
        ];
    }
}
