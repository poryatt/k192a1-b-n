<?php

namespace App\Http\Requests\Payroll;

use App\Models\PayrollPreflightIssue;
use App\Models\PayrollRun;
use Illuminate\Foundation\Http\FormRequest;

class PreflightAckRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        $run = $this->route('run');
        $issue = $this->route('issue');

        return $user !== null
            && $run instanceof PayrollRun
            && $issue instanceof PayrollPreflightIssue
            && $user->can('acknowledgeWarning', $run)
            && (int) $issue->payroll_run_id === (int) $run->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason.required' => 'دلیل تأیید هشدار را وارد کنید.',
            'reason.min' => 'دلیل تأیید هشدار حداقل ۳ نویسه است.',
            'reason.max' => 'دلیل تأیید هشدار حداکثر ۵۰۰ نویسه است.',
            'reason.string' => 'دلیل تأیید هشدار معتبر نیست.',
        ];
    }
}
