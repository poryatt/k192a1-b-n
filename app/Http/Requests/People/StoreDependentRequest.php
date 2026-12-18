<?php

namespace App\Http\Requests\People;

use App\Models\Dependent;
use App\Models\Employee;
use App\Support\NationalId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDependentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        return $employee instanceof Employee
            && ($this->user()?->can('update', $employee) ?? false);
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('national_id'))) {
            $this->merge(['national_id' => NationalId::normalize($this->input('national_id'))]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'relation' => ['required', Rule::in(array_keys(Dependent::RELATIONS))],
            'national_id' => [
                'nullable', 'string', 'regex:/^\d{10}$/',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! NationalId::isValid((string) $value)) {
                        $fail('کد ملی واردشده معتبر نیست؛ رقم کنترل آن را بررسی کنید.');
                    }
                },
            ],
            'birth_date' => ['nullable', 'date', 'before_or_equal:today'],
            'is_insured' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'نام وابسته الزامی است.',
            'relation.required' => 'نسبت وابسته را انتخاب کنید.',
            'relation.in' => 'نسبت انتخاب‌شده معتبر نیست.',
            'national_id.regex' => 'کد ملی باید دقیقاً ۱۰ رقم باشد.',
            'birth_date.before_or_equal' => 'تاریخ تولد نمی‌تواند در آینده باشد.',
        ];
    }
}
