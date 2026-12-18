<?php

namespace App\Http\Requests\Attendance;

use App\Models\PayPeriod;
use App\Support\Jalali;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StorePayPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', PayPeriod::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'year_jalali' => ['required', 'integer', 'between:1400,1420'],
            'month_jalali' => ['required', 'integer', 'between:1,12'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $companyId = $this->user()?->company_id;

                if ($companyId === null) {
                    $validator->errors()->add('month_jalali', 'حساب کاربری به هیچ شرکتی متصل نیست.');

                    return;
                }

                $exists = PayPeriod::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->where('year_jalali', (int) $this->input('year_jalali'))
                    ->where('month_jalali', (int) $this->input('month_jalali'))
                    ->exists();

                if ($exists) {
                    $label = Jalali::monthLabel((int) $this->input('year_jalali'), (int) $this->input('month_jalali'));
                    $validator->errors()->add('month_jalali', "دورهٔ {$label} قبلاً ساخته شده است.");
                }

                try {
                    Jalali::monthBounds((int) $this->input('year_jalali'), (int) $this->input('month_jalali'));
                } catch (\InvalidArgumentException) {
                    $validator->errors()->add('month_jalali', 'سال یا ماه شمسی معتبر نیست.');
                }
            },
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'year_jalali.required' => 'سال شمسی را وارد کنید.',
            'year_jalali.integer' => 'سال شمسی باید عدد باشد.',
            'year_jalali.between' => 'سال شمسی باید بین ۱۴۰۰ تا ۱۴۲۰ باشد.',
            'month_jalali.required' => 'ماه شمسی را انتخاب کنید.',
            'month_jalali.integer' => 'ماه شمسی باید عدد باشد.',
            'month_jalali.between' => 'ماه شمسی باید بین ۱ تا ۱۲ باشد.',
        ];
    }
}
