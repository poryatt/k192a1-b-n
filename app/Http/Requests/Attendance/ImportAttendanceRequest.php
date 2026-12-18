<?php

namespace App\Http\Requests\Attendance;

use Illuminate\Foundation\Http\FormRequest;

class ImportAttendanceRequest extends FormRequest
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
            'file' => ['required', 'file', 'max:2048', 'mimes:csv,txt'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'file.required' => 'یک فایل CSV برای ورود کارکرد انتخاب کنید.',
            'file.file' => 'فایل انتخاب‌شده معتبر نیست.',
            'file.max' => 'حجم فایل نمی‌تواند بیشتر از ۲ مگابایت باشد.',
            'file.mimes' => 'فقط فایل CSV یا متن ساده پذیرفته می‌شود.',
        ];
    }
}
