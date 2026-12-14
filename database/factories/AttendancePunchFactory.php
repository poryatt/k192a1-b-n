<?php

namespace Database\Factories;

use App\Models\AttendanceImportBatch;
use App\Models\AttendancePunch;
use App\Models\Company;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendancePunch>
 */
class AttendancePunchFactory extends Factory
{
    protected $model = AttendancePunch::class;

    public function definition(): array
    {
        $workDate = now()->toDateString();
        $time = fake()->randomElement(['08:00', '17:00']);

        return [
            'company_id' => Company::factory(),
            'attendance_import_batch_id' => AttendanceImportBatch::factory(),
            'employee_id' => null,
            'employee_no_raw' => 'EMP-'.fake()->numerify('####'),
            'work_date' => $workDate,
            'punch_at' => $workDate.' '.$time.':00',
            'direction' => $time === '08:00' ? 'in' : 'out',
            'source_hash' => hash('sha256', fake()->unique()->uuid()),
            'status' => 'pending',
            'row_number' => fake()->numberBetween(2, 250),
            'resolved_by' => null,
            'resolved_at' => null,
            'resolution_reason' => null,
        ];
    }
}
