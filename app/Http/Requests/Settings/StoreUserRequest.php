<?php

namespace App\Http\Requests\Settings;

use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->company !== null
            && $user->can('create', User::class);
    }

    protected function prepareForValidation(): void
    {
        // Normalize before validation so case/whitespace variants cannot bypass uniqueness.
        $this->merge([
            'email' => Str::lower(trim((string) $this->input('email'))),
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')],
            'role' => ['required', 'string', Rule::in(array_keys(User::ROLE_LABELS))],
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
            'name.required' => 'نام کاربر را وارد کنید.',
            'email.required' => 'ایمیل کاربر را وارد کنید.',
            'email.email' => 'قالب ایمیل معتبر نیست.',
            'email.unique' => 'این ایمیل قبلاً در سامانه ثبت شده است.',
            'role.required' => 'نقش کاربر را انتخاب کنید.',
            'role.in' => 'نقش انتخاب‌شده مجاز نیست.',
            'password.required' => 'رمز عبور را وارد کنید.',
            'password.confirmed' => 'تکرار رمز عبور با رمز عبور مطابقت ندارد.',
            'password.min' => 'رمز عبور باید حداقل ۱۲ نویسه باشد.',
            'password.letters' => 'رمز عبور باید حداقل یک حرف داشته باشد.',
            'password.numbers' => 'رمز عبور باید حداقل یک رقم داشته باشد.',
            'password.symbols' => 'رمز عبور باید حداقل یک نویسهٔ ویژه داشته باشد.',
        ];
    }
}
