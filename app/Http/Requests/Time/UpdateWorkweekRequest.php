<?php

namespace App\Http\Requests\Time;

use App\Models\WorkweekDay;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWorkweekRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null
            && $user->company_id !== null
            && $user->can('update', WorkweekDay::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'working' => ['required', 'array', 'min:1'],
            'working.*' => ['integer', 'between:0,6', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'working.required' => 'حداقل یک روز کاری باید انتخاب شود.',
            'working.array' => 'فهرست روزهای کاری معتبر نیست.',
            'working.min' => 'حداقل یک روز کاری باید انتخاب شود.',
            'working.*.integer' => 'شمارهٔ روز هفته باید عدد صحیح باشد.',
            'working.*.between' => 'شمارهٔ روز هفته باید بین ۰ تا ۶ باشد.',
            'working.*.distinct' => 'روز هفته نمی‌تواند تکراری باشد.',
        ];
    }
}
