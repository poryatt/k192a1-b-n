<?php

namespace Tests\Feature;

use App\Exceptions\Time\InvalidWorkingDayRange;
use App\Exceptions\Time\WorkweekNotConfigured;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Holiday;
use App\Models\WorkweekDay;
use App\Services\Time\WorkingDayCalculator;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class HolidayTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    /**
     * Persian weekdays: 0 = Saturday … 6 = Friday.
     *
     * @param  list<int>  $workingWeekdays
     */
    private function setWorkweek(Company $company, array $workingWeekdays): void
    {
        foreach (range(0, 6) as $weekday) {
            WorkweekDay::create([
                'company_id' => $company->id,
                'weekday' => $weekday,
                'is_working' => in_array($weekday, $workingWeekdays, true),
            ]);
        }
    }

    private function makeHoliday(Company $company, string $date, string $title = 'تعطیلی آزمایشی'): Holiday
    {
        return Holiday::create([
            'company_id' => $company->id,
            'holiday_date' => $date,
            'title_fa' => $title,
            'is_synthetic' => true,
            'source_reference' => 'Synthetic fixture — not a legal source',
        ]);
    }

    private function calculator(): WorkingDayCalculator
    {
        return app(WorkingDayCalculator::class);
    }

    public function test_working_day_count_excludes_the_weekend_and_holidays(): void
    {
        $company = $this->makeCompany();
        $this->setWorkweek($company, [0, 1, 2, 3, 4]);

        $from = CarbonImmutable::parse('2026-01-03'); // Saturday
        $to = CarbonImmutable::parse('2026-01-09');   // Friday

        $this->assertSame(5, $this->calculator()->workingDaysBetween($company, $from, $to));

        $this->makeHoliday($company, '2026-01-05'); // Monday, a working day
        $this->makeHoliday($company, '2026-01-08'); // Thursday, already a weekend

        $this->assertSame(4, $this->calculator()->workingDaysBetween($company, $from, $to));

        $this->assertFalse($this->calculator()->isWorkingDay($company, CarbonImmutable::parse('2026-01-05')));
        $this->assertFalse($this->calculator()->isWorkingDay($company, CarbonImmutable::parse('2026-01-08')));
        $this->assertTrue($this->calculator()->isWorkingDay($company, CarbonImmutable::parse('2026-01-06')));
    }

    public function test_holidays_outside_the_range_do_not_change_the_count(): void
    {
        $company = $this->makeCompany();
        $this->setWorkweek($company, [0, 1, 2, 3, 4]);

        $this->makeHoliday($company, '2026-01-02'); // before range
        $this->makeHoliday($company, '2026-01-10'); // after range

        $count = $this->calculator()->workingDaysBetween(
            $company,
            CarbonImmutable::parse('2026-01-03'),
            CarbonImmutable::parse('2026-01-09'),
        );

        $this->assertSame(5, $count);
    }

    public function test_saturday_and_friday_are_mapped_to_persian_weekdays(): void
    {
        $company = $this->makeCompany();
        $this->setWorkweek($company, [0, 1, 2, 3, 4]);

        $this->assertTrue($this->calculator()->isWorkingDay($company, CarbonImmutable::parse('2026-01-03'))); // Saturday
        $this->assertFalse($this->calculator()->isWorkingDay($company, CarbonImmutable::parse('2026-01-09'))); // Friday
    }

    public function test_calculator_refuses_a_company_without_a_configured_workweek(): void
    {
        $company = $this->makeCompany();

        $this->expectException(WorkweekNotConfigured::class);

        $this->calculator()->workingDaysBetween(
            $company,
            CarbonImmutable::parse('2026-01-03'),
            CarbonImmutable::parse('2026-01-09'),
        );
    }

    public function test_calculator_refuses_a_reversed_or_oversized_range(): void
    {
        $company = $this->makeCompany();
        $this->setWorkweek($company, [0, 1, 2, 3, 4]);

        try {
            $this->calculator()->workingDaysBetween(
                $company,
                CarbonImmutable::parse('2026-01-09'),
                CarbonImmutable::parse('2026-01-03'),
            );
            $this->fail('Expected a reversed range to be refused.');
        } catch (InvalidWorkingDayRange) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(InvalidWorkingDayRange::class);

        $this->calculator()->workingDaysBetween(
            $company,
            CarbonImmutable::parse('2026-01-01'),
            CarbonImmutable::parse('2027-01-02'),
        );
    }

    public function test_owner_can_create_a_holiday_with_a_jalali_date_and_it_is_audited(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $response = $this->actingAs($owner)->post('/time/holidays', [
            'holiday_date' => '۱۴۰۴/۱۰/۱۵',
            'title_fa' => 'تعطیلی آزمایشی شرکت',
            'source_reference' => 'Synthetic fixture — not a legal source',
        ]);

        $response->assertRedirect('/time/holidays');

        $holiday = Holiday::withoutGlobalScopes()->where('company_id', $company->id)->firstOrFail();
        $this->assertSame('2026-01-05', $holiday->holiday_date->toDateString());
        $this->assertTrue($holiday->is_synthetic);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'holiday.created',
            'entity_id' => $holiday->id,
            'company_id' => $company->id,
        ]);

        $this->actingAs($owner)
            ->get('/time/holidays')
            ->assertOk()
            ->assertSee('تعطیلی آزمایشی شرکت')
            ->assertSee('۱۴۰۴/۱۰/۱۵')
            ->assertSee('ساختگی');
    }

    public function test_duplicate_holiday_date_for_the_same_company_is_rejected(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->makeHoliday($company, '2026-01-05');

        $this->actingAs($owner)
            ->post('/time/holidays', [
                'holiday_date' => '2026-01-05',
                'title_fa' => 'تعطیلی تکراری',
            ])
            ->assertSessionHasErrors('holiday_date');

        $this->assertSame(
            1,
            Holiday::withoutGlobalScopes()->where('company_id', $company->id)->count(),
        );
    }

    public function test_tenant_isolation_prevents_seeing_or_deleting_another_companys_holiday(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $holiday = $this->makeHoliday($companyA, '2026-01-05', 'تعطیلی شرکت الف');
        $ownerB = $this->makeUser($companyB, 'owner');

        $this->actingAs($ownerB)
            ->get('/time/holidays')
            ->assertOk()
            ->assertDontSee('تعطیلی شرکت الف');

        $this->actingAs($ownerB)
            ->delete("/time/holidays/{$holiday->id}")
            ->assertNotFound();

        $this->assertDatabaseHas('holidays', [
            'id' => $holiday->id,
            'company_id' => $companyA->id,
        ]);
    }

    public function test_accountant_can_view_but_not_create_holidays(): void
    {
        $company = $this->makeCompany();
        $accountant = $this->makeUser($company, 'accountant');

        $this->actingAs($accountant)
            ->get('/time/holidays')
            ->assertOk();

        $this->actingAs($accountant)
            ->post('/time/holidays', [
                'holiday_date' => '2026-01-05',
                'title_fa' => 'تعطیلی غیرمجاز',
            ])
            ->assertForbidden();
    }

    public function test_owner_can_delete_a_holiday_and_it_is_audited(): void
    {
        $company = $this->makeCompany();
        $holiday = $this->makeHoliday($company, '2026-01-05');
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->delete("/time/holidays/{$holiday->id}")
            ->assertRedirect('/time/holidays');

        $this->assertDatabaseMissing('holidays', ['id' => $holiday->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'holiday.deleted',
            'entity_id' => $holiday->id,
            'company_id' => $company->id,
        ]);
    }

    public function test_workweek_update_requires_at_least_one_working_day(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $this->setWorkweek($company, [0, 1, 2, 3, 4]);

        $this->actingAs($owner)
            ->put('/time/workweek', ['working' => []])
            ->assertSessionHasErrors('working');

        $this->assertSame(
            5,
            WorkweekDay::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('is_working', true)
                ->count(),
        );
    }

    public function test_workweek_rejects_a_weekday_outside_zero_to_six_in_persian(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->put('/time/workweek', ['working' => [0, 7]])
            ->assertSessionHasErrors([
                'working.1' => 'شمارهٔ روز هفته باید بین ۰ تا ۶ باشد.',
            ]);
    }

    public function test_owner_can_update_the_workweek_and_it_is_audited(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->get('/time/workweek')
            ->assertOk()
            ->assertSee('شنبه')
            ->assertSee('جمعه');

        $this->actingAs($owner)
            ->put('/time/workweek', ['working' => [0, 1, 2, 3, 4]])
            ->assertRedirect('/time/workweek');

        $this->assertSame(
            5,
            WorkweekDay::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('is_working', true)
                ->count(),
        );

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'workweek.updated',
            'entity_type' => WorkweekDay::class,
            'company_id' => $company->id,
        ]);

        $audit = AuditLog::where('action', 'workweek.updated')->firstOrFail();
        $this->assertSame([0, 1, 2, 3, 4], $audit->after_json['working_weekdays']);

        $this->actingAs($owner)
            ->get('/time/holidays')
            ->assertOk()
            ->assertSee('تنظیم هفتهٔ کاری');
    }

    public function test_holiday_page_has_an_empty_state(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->get('/time/holidays')
            ->assertOk()
            ->assertSee('هنوز تعطیلی ثبت نشده است');
    }
}
