<?php

namespace Database\Factories;

use App\Models\PayrollPreflightIssue;
use App\Models\PayrollRun;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<PayrollPreflightIssue>
 */
class PayrollPreflightIssueFactory extends Factory
{
    protected $model = PayrollPreflightIssue::class;

    public function definition(): array
    {
        return [
            'payroll_run_id' => PayrollRun::factory(),
            'employee_id' => null,
            'code' => 'synthetic.issue',
            'severity' => 'warning',
            'message_fa' => 'یافتهٔ آزمایشی پیش‌بررسی.',
            'resolved_at' => null,
        ];
    }
}
