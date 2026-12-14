<?php

namespace Database\Factories;

use App\Models\AttendanceDay;
use App\Models\Company;
use App\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceDay>
 */
class AttendanceDayFactory extends Factory
{
    protected $model = AttendanceDay::class;

    public function definition(): array
    {
        $workDate = now()->toDateString();

        return [
            'company_id' => Company::factory(),
            'employee_id' => Employee::factory(),
            'work_date' => $workDate,
            'first_in_at' => $workDate.' 08:00:00',
            'last_out_at' => $workDate.' 17:00:00',
            'punch_count' => 2,
            'status' => 'complete',
        ];
    }
}
