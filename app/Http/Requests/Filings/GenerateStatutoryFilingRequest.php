<?php

namespace App\Http\Requests\Filings;

use App\Models\StatutoryFiling;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class GenerateStatutoryFilingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->can('filings.view');
    }

    /**
     * Blank mapping inputs mean "keep the default header", so they are dropped.
     */
    protected function prepareForValidation(): void
    {
        $columnMap = $this->input('column_map');

        if (is_array($columnMap)) {
            $this->merge([
                'column_map' => array_filter(
                    $columnMap,
                    static fn (mixed $title): bool => $title !== null && $title !== '',
                ),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'payroll_run_id' => [
                'required',
                'integer',
                Rule::exists('payroll_runs', 'id')
                    ->where(fn ($query) => $query->where('company_id', $this->user()->company_id)),
            ],
            'kind' => ['required', 'string', Rule::in(StatutoryFiling::KINDS)],
            'year_jalali' => ['required', 'integer', 'min:1300', 'max:1500'],
            'month_jalali' => ['nullable', 'integer', 'min:1', 'max:12'],
            'column_map' => ['nullable', 'array', 'max:12'],
            'column_map.*' => ['string', 'max:64'],
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $kind = $this->input('kind');
                $month = $this->input('month_jalali');
                $hasMonth = $month !== null && $month !== '';

                if (in_array($kind, ['insurance', 'tax_monthly'], true) && ! $hasMonth) {
                    $validator->errors()->add('month_jalali', $this->messages()['month_jalali.required']);
                }

                if ($kind === 'tax_annual' && $hasMonth) {
                    $validator->errors()->add('month_jalali', $this->messages()['month_jalali.prohibited']);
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
            'payroll_run_id.required' => 'دورهٔ حقوق قفل‌شده را انتخاب کنید.',
            'payroll_run_id.integer' => 'شناسهٔ دورهٔ حقوق معتبر نیست.',
            'payroll_run_id.exists' => 'دورهٔ حقوق انتخاب‌شده در این شرکت وجود ندارد.',
            'kind.required' => 'نوع گزارش حقوقی را انتخاب کنید.',
            'kind.string' => 'نوع گزارش حقوقی معتبر نیست.',
            'kind.in' => 'نوع گزارش حقوقی معتبر نیست.',
            'year_jalali.required' => 'سال گزارش را وارد کنید.',
            'year_jalali.integer' => 'سال گزارش معتبر نیست.',
            'year_jalali.min' => 'سال گزارش خارج از بازهٔ مجاز است.',
            'year_jalali.max' => 'سال گزارش خارج از بازهٔ مجاز است.',
            'month_jalali.integer' => 'ماه گزارش معتبر نیست.',
            'month_jalali.min' => 'ماه گزارش باید بین ۱ تا ۱۲ باشد.',
            'month_jalali.max' => 'ماه گزارش باید بین ۱ تا ۱۲ باشد.',
            'month_jalali.required' => 'ماه گزارش برای این نوع گزارش الزامی است.',
            'month_jalali.prohibited' => 'ماه گزارش برای گزارش سالانه نباید ثبت شود.',
            'column_map.array' => 'نگاشت ستون‌ها معتبر نیست.',
            'column_map.max' => 'تعداد ستون‌های نگاشت حداکثر ۱۲ است.',
            'column_map.*.string' => 'عنوان ستون نگاشت معتبر نیست.',
            'column_map.*.max' => 'عنوان ستون نگاشت حداکثر ۶۴ نویسه است.',
        ];
    }
}
