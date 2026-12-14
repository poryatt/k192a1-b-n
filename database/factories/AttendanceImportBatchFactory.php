<?php

namespace Database\Factories;

use App\Models\AttendanceImportBatch;
use App\Models\Company;
use App\Models\PayPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AttendanceImportBatch>
 */
class AttendanceImportBatchFactory extends Factory
{
    protected $model = AttendanceImportBatch::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'pay_period_id' => PayPeriod::factory(),
            'imported_by' => null,
            'original_name' => 'attendance.csv',
            'file_hash' => hash('sha256', fake()->unique()->uuid()),
            'total_rows' => 0,
            'accepted_rows' => 0,
            'rejected_rows' => 0,
            'pending_rows' => 0,
            'errors_json' => [],
        ];
    }
}
