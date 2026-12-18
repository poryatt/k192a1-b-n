<?php

namespace App\Http\Requests\Attendance;

use App\Models\PayPeriod;
use Illuminate\Foundation\Http\FormRequest;

class ReopenPayPeriodRequest extends FormRequest
{
    public function authorize(): bool
    {
        $period = $this->route('period');

        return $period instanceof PayPeriod
            && $this->user()?->can('reopen', $period);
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
            'reason.required' => 'دلیل بازگشایی دوره الزامی است.',
            'reason.min' => 'دلیل بازگشایی باید دست‌کم ۵ نویسه باشد.',
            'reason.max' => 'دلیل بازگشایی نمی‌تواند بیشتر از ۲۰۰ نویسه باشد.',
        ];
    }
}
