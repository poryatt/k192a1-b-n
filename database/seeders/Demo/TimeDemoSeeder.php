<?php

namespace Database\Seeders\Demo;

use App\Models\AttendanceImportBatch;
use App\Models\Company;
use App\Models\Employee;
use App\Models\PayPeriod;
use App\Models\User;
use App\Models\WorkweekDay;
use App\Services\Time\AttendanceImportService;
use App\Support\Jalali;
use Illuminate\Database\Seeder;

class TimeDemoSeeder extends Seeder
{
    public function run(): void
    {
        $company = Company::query()->where('national_id', '10101010101')->firstOrFail();

        $owner = User::query()
            ->where('company_id', $company->id)
            ->where('email', 'owner@kabin.test')
            ->firstOrFail();

        // Synthetic demo calendar: every weekday is working so the made-up demo
        // rows stay calendar-neutral; this is not a real workweek rule.
        foreach (range(0, 6) as $weekday) {
            WorkweekDay::withoutGlobalScopes()->updateOrCreate(
                ['company_id' => $company->id, 'weekday' => $weekday],
                ['is_working' => true],
            );
        }

        // Synthetic attendance for a completed month. Times and days are made up
        // demo values, not a real shift calendar and not a legal rule.
        $attendancePeriod = PayPeriod::query()->firstOrCreate(
            ['company_id' => $company->id, 'year_jalali' => 1405, 'month_jalali' => 8],
            [
                'start_date' => Jalali::monthBounds(1405, 8)[0],
                'end_date' => Jalali::monthBounds(1405, 8)[1],
                'status' => 'open',
            ],
        );

        if (AttendanceImportBatch::query()->where('pay_period_id', $attendancePeriod->id)->doesntExist()) {
            $activeEmployees = Employee::query()
                ->where('company_id', $company->id)
                ->where('status', 'active')
                ->orderBy('employee_no')
                ->get(['employee_no']);

            $rows = ['employee_no,work_date,check_in,check_out'];

            foreach ($activeEmployees as $employee) {
                for ($day = 1; $day <= 10; $day++) {
                    $rows[] = sprintf('%s,1405/08/%02d,08:00,17:00', $employee->employee_no, $day);
                }
            }

            app(AttendanceImportService::class)->importContents(
                $attendancePeriod,
                implode("\n", $rows)."\n",
                'demo-attendance-1405-08.csv',
                $owner,
            );
        }
    }
}
