<?php

namespace App\Http\Requests\Attendance;

use App\Models\AttendanceDay;
use Illuminate\Foundation\Http\FormRequest;

class CorrectAttendanceDayRequest extends FormRequest
{
    public function authorize(): bool
    {
        $day = $this->route('day');

        return $day instanceof AttendanceDay
            && $this->user()?->can('correct', $day);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'first_in' => ['required', 'regex:/^\d{1,2}:\d{2}$/'],
            'last_out' => ['required', 'regex:/^\d{1,2}:\d{2}$/'],
            'reason' => ['required', 'string', 'min:5', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'first_in.required' => 'ساعت ورود اصلاح‌شده را وارد کنید.',
            'first_in.regex' => 'ساعت ورود باید به قالب ۲۴ساعته مانند 09:00 باشد.',
            'last_out.required' => 'ساعت خروج اصلاح‌شده را وارد کنید.',
            'last_out.regex' => 'ساعت خروج باید به قالب ۲۴ساعته مانند 18:00 باشد.',
            'reason.required' => 'دلیل اصلاح روز کارکرد الزامی است.',
            'reason.min' => 'دلیل اصلاح باید دست‌کم ۵ نویسه باشد.',
            'reason.max' => 'دلیل اصلاح نمی‌تواند بیشتر از ۲۰۰ نویسه باشد.',
        ];
    }
}
