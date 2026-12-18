<?php

namespace App\Http\Requests\Leave;

use App\Models\LeaveType;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class StoreLeaveTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', LeaveType::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $name = $this->input('name_fa');
        $code = $this->input('code');

        $this->merge([
            'name_fa' => is_string($name) ? trim($name) : $name,
            'code' => is_string($code) ? strtolower(trim($code)) : $code,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $companyId = $this->user()?->company_id;

        return [
            'name_fa' => ['required', 'string', 'max:191'],
            'code' => [
                'required',
                'string',
                'max:64',
                'regex:/^[a-z0-9][a-z0-9_-]*$/',
                function (string $attribute, mixed $value, Closure $fail) use ($companyId): void {
                    $duplicate = LeaveType::query()
                        ->withoutGlobalScopes()
                        ->where('company_id', $companyId)
                        ->where('code', (string) $value)
                        ->exists();

                    if ($duplicate) {
                        $fail('نوع مرخصی با این کد در همین شرکت قبلاً ثبت شده است.');
                    }
                },
            ],
            'paid_status' => ['sometimes', 'string', 'in:paid,unpaid,unspecified'],
            'requires_approval' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name_fa.required' => 'نام نوع مرخصی الزامی است.',
            'name_fa.max' => 'نام نوع مرخصی نمی‌تواند بیش از ۱۹۱ نویسه باشد.',
            'code.required' => 'کد نوع مرخصی الزامی است.',
            'code.max' => 'کد نوع مرخصی نمی‌تواند بیش از ۶۴ نویسه باشد.',
            'code.regex' => 'کد نوع مرخصی فقط می‌تواند شامل حروف لاتین کوچک، رقم، خط تیره و زیرخط باشد.',
            'paid_status.in' => 'وضعیت حقوقی مرخصی باید یکی از «با حقوق»، «بدون حقوق» یا «نامشخص» باشد.',
            'requires_approval.boolean' => 'مقدار نیاز به تأیید نامعتبر است.',
            'is_active.boolean' => 'مقدار فعال بودن نوع مرخصی نامعتبر است.',
        ];
    }
}
