<?php

namespace App\Http\Requests\Settings;

use App\Support\Digits;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $company = $user?->company;

        return $user !== null
            && $company !== null
            && $user->can('update', $company);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'name' => trim((string) $this->input('name')),
            'national_id' => Digits::compact((string) $this->input('national_id')),
            'registration_no' => $this->normalizeOptional($this->input('registration_no')),
            'insurance_no' => $this->normalizeOptional($this->input('insurance_no')),
            'tax_no' => $this->normalizeOptional($this->input('tax_no')),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company?->id;

        return [
            'name' => ['required', 'string', 'max:200'],
            'national_id' => [
                'required', 'string', 'max:20', 'regex:/^\d{10,11}$/',
                Rule::unique('companies', 'national_id')->ignore($companyId),
            ],
            'registration_no' => [
                'nullable', 'string', 'max:30',
                Rule::unique('companies', 'registration_no')->ignore($companyId),
            ],
            'insurance_no' => ['nullable', 'string', 'max:30'],
            'tax_no' => ['nullable', 'string', 'max:30'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'نام شرکت را وارد کنید.',
            'name.max' => 'نام شرکت حداکثر ۲۰۰ نویسه است.',
            'national_id.required' => 'شناسهٔ ملی شرکت را وارد کنید.',
            'national_id.regex' => 'شناسهٔ ملی شرکت باید ۱۰ یا ۱۱ رقم باشد.',
            'national_id.max' => 'شناسهٔ ملی شرکت باید ۱۰ یا ۱۱ رقم باشد.',
            'national_id.unique' => 'این شناسهٔ ملی قبلاً برای شرکت دیگری ثبت شده است.',
            'registration_no.max' => 'شمارهٔ ثبت حداکثر ۳۰ نویسه است.',
            'registration_no.unique' => 'این شمارهٔ ثبت قبلاً برای شرکت دیگری ثبت شده است.',
            'insurance_no.max' => 'شمارهٔ بیمهٔ شرکت حداکثر ۳۰ نویسه است.',
            'tax_no.max' => 'شمارهٔ مالیاتی حداکثر ۳۰ نویسه است.',
        ];
    }

    private function normalizeOptional(mixed $value): ?string
    {
        $normalized = Digits::toLatin(trim((string) $value));

        return $normalized === '' ? null : $normalized;
    }
}
