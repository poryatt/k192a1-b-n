<?php

namespace App\Http\Requests\People;

use App\Models\Employee;
use App\Support\Digits;
use App\Support\NationalId;
use App\Support\Sheba;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Employee::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $normalized = [];

        if (is_string($this->input('national_id'))) {
            $normalized['national_id'] = NationalId::normalize($this->input('national_id'));
        }

        if (is_string($this->input('insurance_number'))) {
            $compact = Digits::compact($this->input('insurance_number'));
            $normalized['insurance_number'] = $compact === '' ? null : $compact;
        }

        if (is_string($this->input('bank_account'))) {
            $compact = Digits::compact($this->input('bank_account'));
            $normalized['bank_account'] = $compact === '' ? null : $compact;
        }

        if (is_string($this->input('sheba'))) {
            $normalizedSheba = Sheba::normalize($this->input('sheba'));
            $normalized['sheba'] = $normalizedSheba === '' ? null : $normalizedSheba;
        }

        if ($normalized !== []) {
            $this->merge($normalized);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company_id;

        return [
            'employee_no' => [
                'required', 'string', 'max:30',
                Rule::unique('employees', 'employee_no')->where('company_id', $companyId),
            ],
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'national_id' => [
                'required', 'string', 'regex:/^\d{10}$/',
                function (string $attribute, mixed $value, \Closure $fail) use ($companyId): void {
                    if (! NationalId::isValid((string) $value)) {
                        $fail('کد ملی واردشده معتبر نیست؛ رقم کنترل آن را بررسی کنید.');

                        return;
                    }

                    $hash = Employee::hashNationalId((string) $value);
                    $exists = Employee::withoutGlobalScopes()
                        ->where('company_id', $companyId)
                        ->where('national_id_hash', $hash)
                        ->exists();

                    if ($exists) {
                        $fail('کارمندی با این کد ملی در این شرکت ثبت شده است.');
                    }
                },
            ],
            'insurance_number' => [
                'nullable', 'string', 'regex:/^\d{8}$/',
                Rule::unique('employees', 'insurance_number')->where('company_id', $companyId),
            ],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account' => ['nullable', 'string', 'regex:/^\d{6,20}$/'],
            'sheba' => [
                'nullable', 'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! Sheba::isValid((string) $value)) {
                        $fail('شماره شبا معتبر نیست؛ قالب IR و رقم کنترل آن را بررسی کنید.');
                    }
                },
            ],
            'birth_date' => ['nullable', 'date', 'before:today'],
            'hire_date' => ['required', 'date'],
            'termination_date' => ['nullable', 'date', 'after_or_equal:hire_date'],
            'status' => ['required', Rule::in(['active', 'suspended', 'terminated'])],
            'branch_id' => ['nullable', Rule::exists('branches', 'id')->where('company_id', $companyId)],
            'department_id' => ['nullable', Rule::exists('departments', 'id')->where('company_id', $companyId)],
            'position_id' => ['nullable', Rule::exists('positions', 'id')->where('company_id', $companyId)],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'national_id.regex' => 'کد ملی باید دقیقاً ۱۰ رقم باشد.',
            'insurance_number.regex' => 'شماره بیمه باید دقیقاً ۸ رقم باشد.',
            'insurance_number.unique' => 'این شماره بیمه در این شرکت برای کارمند دیگری ثبت شده است.',
            'bank_account.regex' => 'شماره حساب باید بین ۶ تا ۲۰ رقم باشد.',
            'employee_no.unique' => 'این شمارهٔ کارمندی قبلاً استفاده شده است.',
            'termination_date.after_or_equal' => 'تاریخ پایان همکاری نمی‌تواند قبل از تاریخ استخدام باشد.',
        ];
    }
}
