<?php

namespace App\Http\Requests\Leave;

use App\Models\LeaveEntry;
use Illuminate\Foundation\Http\FormRequest;

/** Shared by approve and reject; both policy checks require `leave.approve`. */
class DecideLeaveEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        $entry = $this->route('leaveEntry');

        return $entry instanceof LeaveEntry
            && $this->user()?->can('approve', $entry);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.max' => 'یادداشت تصمیم نمی‌تواند بیش از ۵۰۰ نویسه باشد.',
        ];
    }
}
