<?php

namespace App\Http\Requests\Auth;

use App\Support\Digits;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class OnboardingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'company_name' => trim((string) $this->input('company_name')),
            'national_id' => Digits::compact((string) $this->input('national_id')),
            'registration_no' => Digits::toLatin(trim((string) $this->input('registration_no'))),
            'name' => trim((string) $this->input('name')),
            'email' => Str::lower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:200'],
            'national_id' => [
                'required', 'string', 'max:20',
                'regex:/^\d{10,11}$/',
                Rule::unique('companies', 'national_id'),
            ],
            'registration_no' => [
                'required', 'string', 'max:30',
                Rule::unique('companies', 'registration_no'),
            ],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')],
            'password' => [
                'required',
                'confirmed',
                Password::min(12)->letters()->numbers()->symbols(),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'company_name.required' => 'نام شرکت را وارد کنید.',
            'company_name.max' => 'نام شرکت حداکثر ۲۰۰ نویسه است.',
            'national_id.required' => 'شناسهٔ ملی شرکت را وارد کنید.',
            'national_id.regex' => 'شناسهٔ ملی شرکت باید ۱۰ یا ۱۱ رقم باشد.',
            'national_id.unique' => 'این شناسهٔ ملی قبلاً برای شرکت دیگری ثبت شده است.',
            'registration_no.required' => 'شمارهٔ ثبت شرکت را وارد کنید.',
            'registration_no.max' => 'شمارهٔ ثبت حداکثر ۳۰ نویسه است.',
            'registration_no.unique' => 'این شمارهٔ ثبت قبلاً برای شرکت دیگری ثبت شده است.',
            'name.required' => 'نام مالک را وارد کنید.',
            'name.max' => 'نام مالک حداکثر ۱۵۰ نویسه است.',
            'email.required' => 'ایمیل مالک را وارد کنید.',
            'email.email' => 'قالب ایمیل معتبر نیست.',
            'email.unique' => 'این ایمیل قبلاً در سامانه ثبت شده است.',
            'password.required' => 'رمز عبور را وارد کنید.',
            'password.confirmed' => 'تکرار رمز عبور با رمز عبور مطابقت ندارد.',
            'password.min' => 'رمز عبور باید حداقل ۱۲ نویسه باشد.',
            'password.letters' => 'رمز عبور باید حداقل یک حرف داشته باشد.',
            'password.numbers' => 'رمز عبور باید حداقل یک رقم داشته باشد.',
            'password.symbols' => 'رمز عبور باید حداقل یک نویسهٔ ویژه داشته باشد.',
        ];
    }
}
