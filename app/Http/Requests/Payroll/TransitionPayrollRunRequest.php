<?php

namespace App\Http\Requests\Payroll;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class TransitionPayrollRunRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'expected_version' => ['nullable', 'integer', 'min:1'],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->route()?->getName() !== 'payroll.runs.void') {
                    return;
                }

                if ($validator->errors()->has('reason')) {
                    return;
                }

                $reason = $this->input('reason');
                $trimmed = is_string($reason) ? trim($reason) : '';

                if ($trimmed === '') {
                    $validator->errors()->add('reason', 'دلیل ابطال دورهٔ حقوق را وارد کنید.');

                    return;
                }

                if (mb_strlen($trimmed) < 3) {
                    $validator->errors()->add('reason', 'دلیل ابطال دورهٔ حقوق حداقل ۳ نویسه است.');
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
            'expected_version.integer' => 'شمارهٔ نسخهٔ دورهٔ حقوق معتبر نیست.',
            'expected_version.min' => 'شمارهٔ نسخهٔ دورهٔ حقوق باید دست‌کم ۱ باشد.',
            'reason.string' => 'دلیل ابطال دورهٔ حقوق معتبر نیست.',
            'reason.max' => 'دلیل ابطال دورهٔ حقوق حداکثر ۵۰۰ نویسه است.',
            'reason.required' => 'دلیل ابطال دورهٔ حقوق را وارد کنید.',
            'reason.min' => 'دلیل ابطال دورهٔ حقوق حداقل ۳ نویسه است.',
        ];
    }
}
