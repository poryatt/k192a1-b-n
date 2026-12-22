<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveEntry;
use App\Models\LeaveType;
use App\Models\WorkweekDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class LeaveTest extends TestCase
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

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeType(Company $company, array $overrides = []): LeaveType
    {
        return LeaveType::create(array_merge([
            'company_id' => $company->id,
            'name_fa' => 'مرخصی آزمایشی',
            'code' => 'leave-'.fake()->unique()->numerify('####'),
            'paid_status' => 'unspecified',
            'requires_approval' => true,
            'is_active' => true,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeEntry(
        Company $company,
        Employee $employee,
        LeaveType $type,
        array $overrides = [],
    ): LeaveEntry {
        return LeaveEntry::create(array_merge([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'leave_type_id' => $type->id,
            'starts_on' => '2026-01-03',
            'ends_on' => '2026-01-04',
            'working_days' => 2,
            'status' => 'pending',
            'reason' => null,
        ], $overrides));
    }

    public function test_hr_can_create_a_leave_type_with_unspecified_paid_status_by_default(): void
    {
        $company = $this->makeCompany();
        $hr = $this->makeUser($company, 'hr');

        $this->actingAs($hr)
            ->post('/leave/types', [
                'name_fa' => 'مرخصی سالانهٔ آزمایشی',
                'code' => 'annual',
            ])
            ->assertRedirect('/leave');

        $type = LeaveType::withoutGlobalScopes()->where('company_id', $company->id)->firstOrFail();

        $this->assertSame('مرخصی سالانهٔ آزمایشی', $type->name_fa);
        $this->assertSame('annual', $type->code);
        $this->assertSame('unspecified', $type->paid_status);
        $this->assertTrue($type->requires_approval);
        $this->assertTrue($type->is_active);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'leave.type_created',
            'entity_type' => LeaveType::class,
            'entity_id' => $type->id,
            'company_id' => $company->id,
        ]);

        $this->actingAs($hr)
            ->get('/leave')
            ->assertOk()
            ->assertSee('مرخصی سالانهٔ آزمایشی')
            ->assertSee('نامشخص');

        // Duplicate code in the same company is refused; another company may reuse it.
        $this->actingAs($hr)
            ->post('/leave/types', [
                'name_fa' => 'نوع تکراری',
                'code' => 'annual',
            ])
            ->assertSessionHasErrors('code');

        $this->assertSame(1, LeaveType::withoutGlobalScopes()->where('company_id', $company->id)->count());

        $otherCompany = $this->makeCompany();
        $otherOwner = $this->makeUser($otherCompany, 'owner');

        $this->actingAs($otherOwner)
            ->post('/leave/types', [
                'name_fa' => 'مرخصی شرکت دیگر',
                'code' => 'annual',
            ])
            ->assertRedirect('/leave');

        $this->assertSame(2, LeaveType::withoutGlobalScopes()->where('code', 'annual')->count());
    }

    public function test_leave_page_has_empty_states_before_any_records_exist(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)
            ->get('/leave')
            ->assertOk()
            ->assertSee('هنوز نوع مرخصی ثبت نشده است')
            ->assertSee('هنوز درخواست مرخصی ثبت نشده است')
            ->assertSee('وضعیت حقوقی مرخصی');
    }

    public function test_working_day_count_excludes_the_weekend_and_company_holidays(): void
    {
        $company = $this->makeCompany();
        $this->setWorkweek($company, [0, 1, 2, 3, 4]);

        // Monday 2026-01-05 is a company holiday; Friday 2026-01-09 is a weekend.
        Holiday::create([
            'company_id' => $company->id,
            'holiday_date' => '2026-01-05',
            'title_fa' => 'تعطیلی آزمایشی',
            'is_synthetic' => true,
        ]);

        $employee = $this->makeEmployee($company);
        $type = $this->makeType($company);
        $hr = $this->makeUser($company, 'hr');

        $this->actingAs($hr)
            ->post('/leave/entries', [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'starts_on' => '2026-01-03',
                'ends_on' => '2026-01-09',
                'reason' => 'سفر خانوادگی آزمایشی',
            ])
            ->assertRedirect('/leave');

        $entry = LeaveEntry::withoutGlobalScopes()->firstOrFail();

        $this->assertSame('2026-01-03', $entry->starts_on->toDateString());
        $this->assertSame('2026-01-09', $entry->ends_on->toDateString());
        $this->assertSame(4, $entry->working_days);
        $this->assertSame('pending', $entry->status);
        $this->assertSame($company->id, $entry->company_id);
        $this->assertSame('سفر خانوادگی آزمایشی', $entry->reason);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'leave.entry_created',
            'entity_type' => LeaveEntry::class,
            'entity_id' => $entry->id,
            'company_id' => $company->id,
        ]);
    }

    public function test_jalali_date_input_is_stored_canonically_and_displayed_with_persian_digits(): void
    {
        $company = $this->makeCompany();
        $this->setWorkweek($company, [0, 1, 2, 3, 4]);
        $employee = $this->makeEmployee($company, [
            'first_name' => 'مینا',
            'last_name' => 'آزمونی',
        ]);
        $type = $this->makeType($company, ['name_fa' => 'مرخصی نمایشی']);
        $hr = $this->makeUser($company, 'hr');

        $this->actingAs($hr)
            ->post('/leave/entries', [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'starts_on' => '۱۴۰۴/۱۰/۱۵',
                'ends_on' => '۱۴۰۴/۱۰/۱۶',
            ])
            ->assertRedirect('/leave');

        $entry = LeaveEntry::withoutGlobalScopes()->firstOrFail();

        $this->assertSame('2026-01-05', $entry->starts_on->toDateString());
        $this->assertSame('2026-01-06', $entry->ends_on->toDateString());
        $this->assertSame(2, $entry->working_days);

        $this->actingAs($hr)
            ->get('/leave')
            ->assertOk()
            ->assertSee('مینا آزمونی')
            ->assertSee('۱۴۰۴/۱۰/۱۵')
            ->assertSee('۱۴۰۴/۱۰/۱۶')
            ->assertDontSee('2026-01-05')
            ->assertDontSee('2026-01-06');
    }

    public function test_zero_working_day_range_is_rejected(): void
    {
        $company = $this->makeCompany();
        $this->setWorkweek($company, [0, 1, 2, 3, 4]);
        $employee = $this->makeEmployee($company);
        $type = $this->makeType($company);
        $hr = $this->makeUser($company, 'hr');

        // Friday 2026-01-09 is a weekend day in this workweek.
        $this->actingAs($hr)
            ->post('/leave/entries', [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'starts_on' => '2026-01-09',
                'ends_on' => '2026-01-09',
            ])
            ->assertSessionHasErrors('ends_on');

        $this->assertSame(0, LeaveEntry::withoutGlobalScopes()->count());
        $this->assertDatabaseMissing('audit_logs', ['action' => 'leave.entry_created']);
    }

    public function test_reversed_or_oversized_range_is_rejected(): void
    {
        $company = $this->makeCompany();
        $this->setWorkweek($company, [0, 1, 2, 3, 4]);
        $employee = $this->makeEmployee($company);
        $type = $this->makeType($company);
        $hr = $this->makeUser($company, 'hr');

        $this->actingAs($hr)
            ->post('/leave/entries', [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'starts_on' => '2026-01-06',
                'ends_on' => '2026-01-05',
            ])
            ->assertSessionHasErrors('ends_on');

        $this->actingAs($hr)
            ->post('/leave/entries', [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'starts_on' => '2026-01-01',
                'ends_on' => '2027-01-03',
            ])
            ->assertSessionHasErrors('ends_on');

        $this->assertSame(0, LeaveEntry::withoutGlobalScopes()->count());
    }

    public function test_overlapping_leave_entry_is_rejected_for_the_same_employee(): void
    {
        $company = $this->makeCompany();
        $this->setWorkweek($company, [0, 1, 2, 3, 4]);
        $employee = $this->makeEmployee($company);
        $otherEmployee = $this->makeEmployee($company);
        $type = $this->makeType($company);
        $hr = $this->makeUser($company, 'hr');

        $this->actingAs($hr)
            ->post('/leave/entries', [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'starts_on' => '2026-01-03',
                'ends_on' => '2026-01-05',
            ])
            ->assertRedirect('/leave');

        // Same employee, overlapping on Monday 2026-01-05.
        $this->actingAs($hr)
            ->post('/leave/entries', [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'starts_on' => '2026-01-05',
                'ends_on' => '2026-01-06',
            ])
            ->assertSessionHasErrors('starts_on');

        $this->assertSame(1, LeaveEntry::withoutGlobalScopes()->where('employee_id', $employee->id)->count());

        // Adjacent range for the same employee is allowed.
        $this->actingAs($hr)
            ->post('/leave/entries', [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'starts_on' => '2026-01-06',
                'ends_on' => '2026-01-07',
            ])
            ->assertRedirect('/leave');

        // Another employee may take the same dates.
        $this->actingAs($hr)
            ->post('/leave/entries', [
                'employee_id' => $otherEmployee->id,
                'leave_type_id' => $type->id,
                'starts_on' => '2026-01-03',
                'ends_on' => '2026-01-05',
            ])
            ->assertRedirect('/leave');

        $this->assertSame(3, LeaveEntry::withoutGlobalScopes()->count());
    }

    public function test_pending_entry_can_be_edited_with_recomputed_working_days_and_is_audited(): void
    {
        $company = $this->makeCompany();
        $this->setWorkweek($company, [0, 1, 2, 3, 4]);
        $employee = $this->makeEmployee($company);
        $type = $this->makeType($company);
        $otherType = $this->makeType($company, ['name_fa' => 'نوع دیگر']);
        $hr = $this->makeUser($company, 'hr');

        $entry = $this->makeEntry($company, $employee, $type, [
            'starts_on' => '2026-01-03',
            'ends_on' => '2026-01-03',
            'working_days' => 1,
        ]);

        $this->actingAs($hr)
            ->get("/leave/entries/{$entry->id}/edit")
            ->assertOk()
            ->assertSee('۱۴۰۴/۱۰/۱۳')
            ->assertSee('ویرایش درخواست مرخصی');

        $this->actingAs($hr)
            ->put("/leave/entries/{$entry->id}", [
                'leave_type_id' => $otherType->id,
                'starts_on' => '۱۴۰۴/۱۰/۱۳',
                'ends_on' => '۱۴۰۴/۱۰/۱۵',
                'reason' => 'بازهٔ اصلاح‌شده',
            ])
            ->assertRedirect('/leave');

        $entry = LeaveEntry::withoutGlobalScopes()->findOrFail($entry->id);

        $this->assertSame($otherType->id, $entry->leave_type_id);
        $this->assertSame('2026-01-03', $entry->starts_on->toDateString());
        $this->assertSame('2026-01-05', $entry->ends_on->toDateString());
        $this->assertSame(3, $entry->working_days);
        $this->assertSame('بازهٔ اصلاح‌شده', $entry->reason);
        $this->assertSame('pending', $entry->status);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'leave.entry_updated',
            'entity_id' => $entry->id,
            'company_id' => $company->id,
        ]);
    }

    public function test_approved_and_cancelled_entries_cannot_be_edited(): void
    {
        $company = $this->makeCompany();
        $this->setWorkweek($company, [0, 1, 2, 3, 4]);
        $employee = $this->makeEmployee($company);
        $type = $this->makeType($company);
        $owner = $this->makeUser($company, 'owner');
        $hr = $this->makeUser($company, 'hr');

        $approved = $this->makeEntry($company, $employee, $type, [
            'starts_on' => '2026-01-03',
            'ends_on' => '2026-01-04',
            'working_days' => 2,
            'reason' => 'درخواست اول',
        ]);

        $this->actingAs($owner)
            ->post("/leave/entries/{$approved->id}/approve")
            ->assertRedirect('/leave');

        $approved = LeaveEntry::withoutGlobalScopes()->findOrFail($approved->id);

        $this->assertSame('approved', $approved->status);
        $this->assertSame($owner->id, $approved->decided_by);
        $this->assertNotNull($approved->decided_at);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'leave.entry_approved',
            'entity_id' => $approved->id,
            'company_id' => $company->id,
        ]);

        $this->actingAs($hr)
            ->get("/leave/entries/{$approved->id}/edit")
            ->assertRedirect('/leave')
            ->assertSessionHasErrors('status');

        $this->actingAs($hr)
            ->put("/leave/entries/{$approved->id}", [
                'leave_type_id' => $type->id,
                'starts_on' => '2026-01-06',
                'ends_on' => '2026-01-07',
                'reason' => 'تلاش برای ویرایش تأییدشده',
            ])
            ->assertSessionHasErrors('status');

        $approved = LeaveEntry::withoutGlobalScopes()->findOrFail($approved->id);
        $this->assertSame('2026-01-03', $approved->starts_on->toDateString());
        $this->assertSame('2026-01-04', $approved->ends_on->toDateString());
        $this->assertSame('درخواست اول', $approved->reason);
        $this->assertSame('approved', $approved->status);

        // Cancelling an approved entry is a status change with audit, not an edit.
        $this->actingAs($hr)
            ->post("/leave/entries/{$approved->id}/cancel")
            ->assertRedirect('/leave');

        $cancelled = LeaveEntry::withoutGlobalScopes()->findOrFail($approved->id);
        $this->assertSame('cancelled', $cancelled->status);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'leave.entry_cancelled',
            'entity_id' => $cancelled->id,
            'company_id' => $company->id,
        ]);

        $this->actingAs($hr)
            ->put("/leave/entries/{$cancelled->id}", [
                'leave_type_id' => $type->id,
                'starts_on' => '2026-01-06',
                'ends_on' => '2026-01-07',
                'reason' => 'تلاش برای ویرایش لغوشده',
            ])
            ->assertSessionHasErrors('status');

        $cancelled = LeaveEntry::withoutGlobalScopes()->findOrFail($cancelled->id);
        $this->assertSame('cancelled', $cancelled->status);
        $this->assertSame('درخواست اول', $cancelled->reason);

        // A cancelled entry no longer blocks a new overlapping request.
        $this->actingAs($hr)
            ->post('/leave/entries', [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'starts_on' => '2026-01-03',
                'ends_on' => '2026-01-04',
            ])
            ->assertRedirect('/leave');

        $this->assertSame(2, LeaveEntry::withoutGlobalScopes()->where('employee_id', $employee->id)->count());
    }

    public function test_hr_can_create_owner_can_decide_and_accountant_is_read_only(): void
    {
        $company = $this->makeCompany();
        $this->setWorkweek($company, [0, 1, 2, 3, 4]);
        $employee = $this->makeEmployee($company);
        $type = $this->makeType($company);
        $hr = $this->makeUser($company, 'hr');
        $owner = $this->makeUser($company, 'owner');
        $accountant = $this->makeUser($company, 'accountant');

        $this->actingAs($hr)
            ->post('/leave/entries', [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'starts_on' => '2026-01-03',
                'ends_on' => '2026-01-04',
            ])
            ->assertRedirect('/leave');

        $first = LeaveEntry::withoutGlobalScopes()->firstOrFail();

        $this->actingAs($hr)
            ->post('/leave/entries', [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'starts_on' => '2026-01-06',
                'ends_on' => '2026-01-07',
            ])
            ->assertRedirect('/leave');

        $second = LeaveEntry::withoutGlobalScopes()
            ->where('id', '!=', $first->id)
            ->firstOrFail();

        // Accountant may view the list but not create or decide.
        $response = $this->actingAs($accountant)
            ->get('/leave')
            ->assertOk()
            ->assertSee($type->name_fa);

        $main = Str::between($response->getContent(), '<main', '</main>');
        $this->assertStringNotContainsString('ثبت درخواست مرخصی', $main);
        $this->assertStringNotContainsString(route('leave.entries.store'), $main);

        $this->actingAs($accountant)
            ->post('/leave/types', ['name_fa' => 'نفوذ', 'code' => 'hack'])
            ->assertForbidden();

        $this->actingAs($accountant)
            ->post('/leave/entries', [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'starts_on' => '2026-01-10',
                'ends_on' => '2026-01-10',
            ])
            ->assertForbidden();

        $this->actingAs($accountant)
            ->put("/leave/entries/{$first->id}", [
                'leave_type_id' => $type->id,
                'starts_on' => '2026-01-10',
                'ends_on' => '2026-01-10',
            ])
            ->assertForbidden();

        $this->actingAs($accountant)
            ->post("/leave/entries/{$first->id}/approve")
            ->assertForbidden();

        $this->actingAs($accountant)
            ->post("/leave/entries/{$first->id}/reject")
            ->assertForbidden();

        $this->actingAs($accountant)
            ->post("/leave/entries/{$first->id}/cancel")
            ->assertForbidden();

        // HR has manage but not approve.
        $this->actingAs($hr)
            ->post("/leave/entries/{$first->id}/approve")
            ->assertForbidden();

        $this->actingAs($hr)
            ->post("/leave/entries/{$first->id}/reject")
            ->assertForbidden();

        // Owner approves the first and rejects the second.
        $this->actingAs($owner)
            ->post("/leave/entries/{$first->id}/approve")
            ->assertRedirect('/leave');

        $first = LeaveEntry::withoutGlobalScopes()->findOrFail($first->id);
        $this->assertSame('approved', $first->status);
        $this->assertSame($owner->id, $first->decided_by);
        $this->assertNotNull($first->decided_at);

        $this->actingAs($owner)
            ->post("/leave/entries/{$second->id}/reject")
            ->assertRedirect('/leave');

        $second = LeaveEntry::withoutGlobalScopes()->findOrFail($second->id);
        $this->assertSame('rejected', $second->status);
        $this->assertSame($owner->id, $second->decided_by);
        $this->assertNotNull($second->decided_at);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'leave.entry_approved',
            'entity_id' => $first->id,
            'company_id' => $company->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'leave.entry_rejected',
            'entity_id' => $second->id,
            'company_id' => $company->id,
        ]);

        // Only pending entries can be decided.
        $this->actingAs($owner)
            ->post("/leave/entries/{$first->id}/approve")
            ->assertSessionHasErrors('status');

        $this->actingAs($owner)
            ->post("/leave/entries/{$second->id}/approve")
            ->assertSessionHasErrors('status');

        $this->assertSame(
            'approved',
            LeaveEntry::withoutGlobalScopes()->findOrFail($first->id)->status,
        );
        $this->assertSame(
            'rejected',
            LeaveEntry::withoutGlobalScopes()->findOrFail($second->id)->status,
        );
    }

    public function test_leave_entries_and_types_are_isolated_between_companies(): void
    {
        $companyA = $this->makeCompany();
        $this->setWorkweek($companyA, [0, 1, 2, 3, 4]);
        $employeeA = $this->makeEmployee($companyA, [
            'first_name' => 'کارمند',
            'last_name' => 'شرکت الف',
        ]);
        $typeA = $this->makeType($companyA, ['name_fa' => 'مرخصی شرکت الف']);
        $entryA = $this->makeEntry($companyA, $employeeA, $typeA, [
            'reason' => 'توضیح محرمانهٔ شرکت الف',
        ]);

        $companyB = $this->makeCompany();
        $this->setWorkweek($companyB, [0, 1, 2, 3, 4]);
        $employeeB = $this->makeEmployee($companyB);
        $typeB = $this->makeType($companyB, ['name_fa' => 'مرخصی شرکت ب']);
        $ownerB = $this->makeUser($companyB, 'owner');

        $this->actingAs($ownerB)
            ->get('/leave')
            ->assertOk()
            ->assertDontSee('کارمند شرکت الف')
            ->assertDontSee('مرخصی شرکت الف')
            ->assertDontSee('توضیح محرمانهٔ شرکت الف');

        $this->actingAs($ownerB)
            ->get("/leave/entries/{$entryA->id}/edit")
            ->assertNotFound();

        $this->actingAs($ownerB)
            ->put("/leave/entries/{$entryA->id}", [
                'leave_type_id' => $typeB->id,
                'starts_on' => '2026-01-06',
                'ends_on' => '2026-01-07',
            ])
            ->assertNotFound();

        $this->actingAs($ownerB)
            ->post("/leave/entries/{$entryA->id}/approve")
            ->assertNotFound();

        $this->actingAs($ownerB)
            ->post("/leave/entries/{$entryA->id}/reject")
            ->assertNotFound();

        $this->actingAs($ownerB)
            ->post("/leave/entries/{$entryA->id}/cancel")
            ->assertNotFound();

        // Foreign employee or leave type cannot be used when creating.
        $this->actingAs($ownerB)
            ->post('/leave/entries', [
                'employee_id' => $employeeA->id,
                'leave_type_id' => $typeB->id,
                'starts_on' => '2026-01-03',
                'ends_on' => '2026-01-04',
            ])
            ->assertSessionHasErrors('employee_id');

        $this->actingAs($ownerB)
            ->post('/leave/entries', [
                'employee_id' => $employeeB->id,
                'leave_type_id' => $typeA->id,
                'starts_on' => '2026-01-03',
                'ends_on' => '2026-01-04',
            ])
            ->assertSessionHasErrors('leave_type_id');

        $this->assertSame(1, LeaveEntry::withoutGlobalScopes()->count());
        $this->assertSame(0, LeaveEntry::withoutGlobalScopes()->where('company_id', $companyB->id)->count());
        $this->assertDatabaseHas('leave_entries', [
            'id' => $entryA->id,
            'company_id' => $companyA->id,
        ]);
        $this->assertDatabaseMissing('leave_entries', [
            'company_id' => $companyB->id,
        ]);
    }

    public function test_leave_audit_payloads_are_redacted_and_append_only(): void
    {
        $company = $this->makeCompany();
        $this->setWorkweek($company, [0, 1, 2, 3, 4]);
        $employee = $this->makeEmployee($company);
        $type = $this->makeType($company);
        $hr = $this->makeUser($company, 'hr');
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($hr)
            ->post('/leave/types', [
                'name_fa' => 'نوع حسابرسی‌شده',
                'code' => 'audited',
            ])
            ->assertRedirect('/leave');

        $this->actingAs($hr)
            ->post('/leave/entries', [
                'employee_id' => $employee->id,
                'leave_type_id' => $type->id,
                'starts_on' => '2026-01-03',
                'ends_on' => '2026-01-04',
                'reason' => 'توضیح آزمایشی بدون دادهٔ حساس',
            ])
            ->assertRedirect('/leave');

        $entry = LeaveEntry::withoutGlobalScopes()->where('company_id', $company->id)->firstOrFail();

        $this->actingAs($owner)
            ->post("/leave/entries/{$entry->id}/approve")
            ->assertRedirect('/leave');

        $this->actingAs($hr)
            ->post("/leave/entries/{$entry->id}/cancel", ['reason' => 'لغو آزمایشی'])
            ->assertRedirect('/leave');

        $logs = AuditLog::where('company_id', $company->id)
            ->where('action', 'like', 'leave.%')
            ->get();

        $this->assertNotEmpty($logs);

        $sensitiveKeys = [
            'password',
            'remember_token',
            'national_id_encrypted',
            'national_id_hash',
            'bank_account',
            'bank_iban',
            'bank_card',
        ];

        foreach ($logs as $log) {
            $payload = json_encode([$log->before_json, $log->after_json], JSON_UNESCAPED_UNICODE);

            foreach ($sensitiveKeys as $key) {
                $this->assertStringNotContainsString($key, (string) $payload);
            }

            $this->assertSame([], array_values(array_intersect(
                $sensitiveKeys,
                array_keys(array_merge($log->before_json ?? [], $log->after_json ?? [])),
            )));
        }

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'leave.type_created',
            'company_id' => $company->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'leave.entry_approved',
            'entity_id' => $entry->id,
            'company_id' => $company->id,
        ]);

        $cancelledLog = AuditLog::where('action', 'leave.entry_cancelled')
            ->where('entity_id', $entry->id)
            ->firstOrFail();
        $this->assertSame('لغو آزمایشی', $cancelledLog->reason);
    }

    public function test_leave_mutation_routes_use_inline_throttle_middleware_and_enforce_it(): void
    {
        $names = [
            'leave.types.store',
            'leave.entries.store',
            'leave.entries.update',
            'leave.entries.approve',
            'leave.entries.reject',
            'leave.entries.cancel',
        ];

        foreach ($names as $name) {
            $route = app('router')->getRoutes()->getByName($name);
            $this->assertNotNull($route, "Route [{$name}] is not registered.");
            $this->assertContains('throttle:10,1', $route->gatherMiddleware());
        }

        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($owner)
                ->post('/leave/types', [])
                ->assertSessionHasErrors('name_fa');
        }

        $this->actingAs($owner)
            ->post('/leave/types', [])
            ->assertStatus(429);
    }
}
