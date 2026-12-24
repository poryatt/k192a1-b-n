<?php

namespace App\Http\Requests\Payroll;

use App\Models\PayPeriod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ConfirmBasisRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $period = $this->route('period');

        return $user !== null
            && $user->can('payroll.manage')
            && $period instanceof PayPeriod
            && $user->company_id !== null
            && (int) $user->company_id === (int) $period->company_id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'housing_basis' => ['required', 'string', 'max:30'],
            'housing_custom_rial' => ['nullable', 'integer', 'min:0'],
            'list_total_basis' => [
                'required',
                'string',
                'max:30',
            ],
            'rounding_policy' => ['required', 'string', 'max:30'],
            'pending_bonus_decision' => ['required', 'string', Rule::in(['exclude', 'include'])],
            'pending_bonus_source' => ['nullable', 'required_if:pending_bonus_decision,include', 'string', 'max:200'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'housing_basis.required' => 'مبنای مسکن را انتخاب کنید.',
            'housing_basis.string' => 'مبنای مسکن انتخاب‌شده معتبر نیست.',
            'housing_basis.max' => 'مبنای مسکن انتخاب‌شده معتبر نیست.',
            'housing_custom_rial.integer' => 'مبلغ سفارشی مبنای مسکن باید عدد صحیح ریال باشد.',
            'housing_custom_rial.min' => 'مبلغ سفارشی مبنای مسکن نمی‌تواند منفی باشد.',
            'list_total_basis.required' => 'مبنای کل بیمه (list_total_basis) را انتخاب کنید.',
            'list_total_basis.string' => 'مبنای کل بیمه انتخاب‌شده معتبر نیست.',
            'list_total_basis.max' => 'مبنای کل بیمه انتخاب‌شده معتبر نیست.',
            'rounding_policy.required' => 'سیاست گردکردن را انتخاب کنید.',
            'rounding_policy.string' => 'سیاست گردکردن انتخاب‌شده معتبر نیست.',
            'rounding_policy.max' => 'سیاست گردکردن انتخاب‌شده معتبر نیست.',
            'pending_bonus_decision.required' => 'دربارهٔ پاداش اطلاعیهٔ معلق تصمیم صریح بگیرید.',
            'pending_bonus_decision.in' => 'تصمیم پاداش اطلاعیهٔ معلق باید «اعمال نشود» یا «با منبع تأییدشده اعمال شود» باشد.',
            'pending_bonus_source.required_if' => 'برای اعمال پاداش اطلاعیهٔ معلق، منبع تأییدشده را وارد کنید.',
            'pending_bonus_source.string' => 'منبع پاداش اطلاعیهٔ معلق معتبر نیست.',
            'pending_bonus_source.max' => 'منبع پاداش اطلاعیهٔ معلق معتبر نیست.',
            'reason.string' => 'دلیل تأیید حداکثر ۲۵۵ نویسه است.',
            'reason.max' => 'دلیل تأیید حداکثر ۲۵۵ نویسه است.',
        ];
    }
}
