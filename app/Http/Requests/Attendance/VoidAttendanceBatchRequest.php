<?php

namespace App\Http\Requests\Attendance;

use App\Models\AttendanceImportBatch;
use Illuminate\Foundation\Http\FormRequest;

class VoidAttendanceBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        $batch = $this->route('batch');

        return $batch instanceof AttendanceImportBatch
            && $this->user()?->can('void', $batch);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:5', 'max:200'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'دلیل ابطال فایل الزامی است.',
            'reason.min' => 'دلیل ابطال باید دست‌کم ۵ نویسه باشد.',
            'reason.max' => 'دلیل ابطال نمی‌تواند بیشتر از ۲۰۰ نویسه باشد.',
        ];
    }
}
