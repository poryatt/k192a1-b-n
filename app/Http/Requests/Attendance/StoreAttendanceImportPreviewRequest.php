<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAttendanceImportPreviewRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('attendance.manage') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'pay_period_id' => [
                'required',
                'integer',
                Rule::exists('pay_periods', 'id')
                    ->where(fn (Builder $query) => $query->where('company_id', $this->user()?->company_id)),
            ],
            'file' => ['required', 'file', 'max:2048', 'mimes:csv,txt'],
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('file')) {
                    return;
                }

                $file = $this->file('file');

                if ($file === null) {
                    return;
                }

                $extension = strtolower($file->getClientOriginalExtension());

                if (! in_array($extension, ['csv', 'txt'], true)) {
                    $validator->errors()->add(
                        'file',
                        'فقط فایل CSV یا متن ساده (با پسوند csv یا txt) پذیرفته می‌شود.',
                    );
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
            'pay_period_id.required' => 'دورهٔ کارکرد را انتخاب کنید.',
            'pay_period_id.integer' => 'دورهٔ کارکرد انتخاب‌شده معتبر نیست.',
            'pay_period_id.exists' => 'دورهٔ کارکرد انتخاب‌شده در این شرکت وجود ندارد.',
            'file.required' => 'یک فایل CSV برای پیش‌نمایش انتخاب کنید.',
            'file.file' => 'فایل انتخاب‌شده معتبر نیست.',
            'file.max' => 'حجم فایل نمی‌تواند بیشتر از ۲ مگابایت باشد.',
            'file.mimes' => 'فقط فایل CSV یا متن ساده (با پسوند csv یا txt) پذیرفته می‌شود.',
        ];
    }
}
