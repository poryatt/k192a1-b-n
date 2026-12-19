<?php

namespace Tests\Feature\EndToEnd;

use App\Models\AllowanceType;
use App\Models\AttendanceDay;
use App\Models\AttendanceImportBatch;
use App\Models\AttendanceImportPreview;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Contract;
use App\Models\ContractAllowance;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Holiday;
use App\Models\LeaveEntry;
use App\Models\LeaveType;
use App\Models\PayPeriod;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class CoreFlowTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_core_flow_connects_end_to_end(): void
    {
        // Step 1: Onboard a new company as a guest, then prove logout and login.
        $this->get('/onboarding')->assertOk();

        $this->post('/onboarding', [
            'company_name' => 'شرکت نوپای آزمون',
            'national_id' => '10101010101',
            'registration_no' => 'REG-9001',
            'name' => 'سارا محمدی',
            'email' => 'owner@newcompany.test',
            'password' => 'Strong!Pass1405',
            'password_confirmation' => 'Strong!Pass1405',
        ])
            ->assertRedirect('/dashboard')
            ->assertSessionHasNoErrors();

        $company = Company::withoutGlobalScopes()->firstOrFail();
        $owner = User::where('email', 'owner@newcompany.test')->firstOrFail();
        $this->assertAuthenticatedAs($owner);

        $this->post('/logout')->assertRedirect('/login');

        $this->post('/login', [
            'email' => 'owner@newcompany.test',
            'password' => 'Strong!Pass1405',
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($owner);

        // Step 2: Create an organization department and position as owner.
        $this->from('/organization')
            ->post('/organization/departments', [
                'name' => 'واحد فناوری اطلاعات',
            ])
            ->assertRedirect('/organization')
            ->assertSessionHasNoErrors();

        $department = Department::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('name', 'واحد فناوری اطلاعات')
            ->firstOrFail();
        $this->assertSame($company->id, $department->company_id);

        $this->from('/organization')
            ->post('/organization/positions', [
                'title' => 'کارشناس نرم‌افزار',
                'code' => 'POS-001',
            ])
            ->assertRedirect('/organization')
            ->assertSessionHasNoErrors();

        $position = Position::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('code', 'POS-001')
            ->firstOrFail();
        $this->assertSame('کارشناس نرم‌افزار', $position->title);

        // Step 3: Create the employee file.
        $employeeResponse = $this->post('/employees', [
            'employee_no' => 'EMP-9001',
            'first_name' => 'لیلا',
            'last_name' => 'صادقی',
            'national_id' => '1234567891',
            'hire_date' => '2024-01-15',
            'status' => 'active',
        ]);
        $employeeResponse->assertSessionHasNoErrors();

        $employee = Employee::withoutGlobalScopes()
            ->where('employee_no', 'EMP-9001')
            ->firstOrFail();
        $employeeResponse->assertRedirect("/employees/{$employee->id}");
        $this->assertSame($company->id, $employee->company_id);

        // Step 4: Create an allowance type, a contract, and a contract allowance.
        $this->post('/settings/allowance-types', [
            'code' => 'SYN-MEAL',
            'name' => 'کمک‌هزینهٔ غذا (نمونه)',
            'calc_type' => 'fixed',
            'effective_from' => '2024-01-01',
            'source_note' => 'دادهٔ ساختگی نمونه',
        ])
            ->assertStatus(302)
            ->assertSessionHasNoErrors();

        $allowanceType = AllowanceType::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('code', 'SYN-MEAL')
            ->firstOrFail();

        $contractResponse = $this->post("/employees/{$employee->id}/contracts", [
            'contract_no' => 'CT-9001',
            'type' => 'permanent',
            'start_date' => '2024-01-01',
            'end_date' => null,
            'base_salary_rial' => 90000000,
            'status' => 'active',
            'signed_at' => '2024-01-01',
        ]);
        $contractResponse->assertSessionHasNoErrors();

        $contract = Contract::withoutGlobalScopes()
            ->where('contract_no', 'CT-9001')
            ->firstOrFail();
        $contractResponse->assertRedirect("/contracts/{$contract->id}");
        $this->assertSame($company->id, $contract->company_id);
        $this->assertSame($employee->id, $contract->employee_id);

        $this->post("/contracts/{$contract->id}/allowances", [
            'allowance_type_id' => $allowanceType->id,
            'amount_rial' => 15000000,
            'effective_from' => '2024-02-01',
            'source' => 'قرارداد نمونه، بند ۳',
        ])
            ->assertRedirect("/contracts/{$contract->id}")
            ->assertSessionHasNoErrors();

        $contractAllowance = ContractAllowance::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('contract_id', $contract->id)
            ->firstOrFail();
        $this->assertSame($allowanceType->id, $contractAllowance->allowance_type_id);
        $this->assertSame(15000000, $contractAllowance->amount_rial);

        // Step 5: Configure the company workweek and a synthetic holiday.
        $this->put('/time/workweek', [
            'working' => [0, 1, 2, 3, 4],
        ])
            ->assertRedirect('/time/workweek')
            ->assertSessionHasNoErrors();

        $this->post('/time/holidays', [
            'holiday_date' => '۱۴۰۴/۱۰/۱۵',
            'title_fa' => 'تعطیلی آزمایشی شرکت',
            'source_reference' => 'Synthetic fixture — not a legal source',
        ])
            ->assertRedirect('/time/holidays')
            ->assertSessionHasNoErrors();

        $holiday = Holiday::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->firstOrFail();
        $this->assertSame('2026-01-05', $holiday->holiday_date->toDateString());

        // Step 6: Create a pay period, preview a CSV, and commit the import.
        $periodResponse = $this->post('/attendance/periods', [
            'year_jalali' => 1405,
            'month_jalali' => 9,
        ]);
        $periodResponse->assertSessionHasNoErrors();

        $period = PayPeriod::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('year_jalali', 1405)
            ->where('month_jalali', 9)
            ->firstOrFail();
        $periodResponse->assertRedirect(route('attendance.periods.show', $period));
        $this->assertSame('open', $period->status);

        $contents = implode("\n", [
            'کد کارمندی,تاریخ کارکرد,ساعت ورود,ساعت خروج',
            'EMP-9001,1405/09/01,08:00,17:00',
            'EMP-9001,1405/09/02,08:15,17:05',
        ]);
        $file = UploadedFile::fake()->createWithContent('attendance.csv', $contents);

        $previewResponse = $this->post('/attendance/import/preview', [
            'pay_period_id' => $period->id,
            'file' => $file,
        ]);
        $previewResponse->assertSessionHasNoErrors();

        $preview = AttendanceImportPreview::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('pay_period_id', $period->id)
            ->latest('id')
            ->firstOrFail();
        $previewResponse->assertRedirect(route('attendance.import.preview.show', $preview));

        $this->get(route('attendance.import.preview.show', $preview))->assertOk();

        $this->post("/attendance/import/preview/{$preview->id}/commit", [
            'mapping' => [
                'employee_no' => 0,
                'work_date' => 1,
                'check_in' => 2,
                'check_out' => 3,
            ],
        ])
            ->assertRedirect(route('attendance.periods.show', $period))
            ->assertSessionHasNoErrors();

        $batch = AttendanceImportBatch::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('pay_period_id', $period->id)
            ->firstOrFail();
        $this->assertSame(2, $batch->accepted_rows);
        $this->assertSame(2, AttendanceDay::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->count());

        // Step 7: Create a leave type, request leave, and have the owner approve it.
        $this->post('/leave/types', [
            'name_fa' => 'مرخصی سالانهٔ آزمایشی',
            'code' => 'annual',
        ])
            ->assertRedirect('/leave')
            ->assertSessionHasNoErrors();

        $leaveType = LeaveType::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('code', 'annual')
            ->firstOrFail();

        $this->post('/leave/entries', [
            'employee_id' => $employee->id,
            'leave_type_id' => $leaveType->id,
            'starts_on' => '2026-01-03',
            'ends_on' => '2026-01-09',
            'reason' => 'سفر خانوادگی آزمایشی',
        ])
            ->assertRedirect('/leave')
            ->assertSessionHasNoErrors();

        $entry = LeaveEntry::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->where('employee_id', $employee->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(4, $entry->working_days);
        $this->assertSame('pending', $entry->status);

        $this->post("/leave/entries/{$entry->id}/approve")
            ->assertRedirect('/leave')
            ->assertSessionHasNoErrors();

        $entry = LeaveEntry::withoutGlobalScopes()->findOrFail($entry->id);
        $this->assertSame('approved', $entry->status);

        // Step 8: Close the attendance period after the successful import.
        $this->post("/attendance/periods/{$period->id}/close")
            ->assertRedirect(route('attendance.periods.show', $period))
            ->assertSessionHasNoErrors();

        $period = PayPeriod::withoutGlobalScopes()->findOrFail($period->id);
        $this->assertSame('closed', $period->status);

        // Step 9: The owner can view the audit log and every flow action is present.
        $this->get('/audit-logs')->assertOk();

        $recordedActions = AuditLog::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->pluck('action')
            ->all();

        $expectedActions = [
            'company.onboarded',
            'auth.logout',
            'auth.login',
            'department.created',
            'position.created',
            'employee.created',
            'allowance_type.created',
            'contract.created',
            'contract_allowance.created',
            'workweek.updated',
            'holiday.created',
            'attendance.period_created',
            'attendance.import_previewed',
            'attendance.imported',
            'leave.type_created',
            'leave.entry_created',
            'leave.entry_approved',
            'attendance.period_closed',
        ];

        foreach ($expectedActions as $action) {
            $this->assertContains($action, $recordedActions, "Missing audit action [{$action}].");
        }

        // Step 10: A second tenant cannot reach the first tenant's records.
        $otherCompany = $this->makeCompany();
        $otherUser = $this->makeUser($otherCompany, 'owner');

        $this->actingAs($otherUser);
        $this->get("/employees/{$employee->id}")->assertNotFound();
        $this->get("/contracts/{$contract->id}")->assertNotFound();
        $this->get("/attendance/periods/{$period->id}")->assertNotFound();
    }
}
