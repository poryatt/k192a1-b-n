<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Dependent;
use App\Models\Document;
use App\Models\Employee;
use App\Models\User;
use App\Policies\DocumentPolicy;
use App\Services\People\DependentService;
use App\Services\People\EmployeeService;
use App\Support\Audit\AuditMap;
use App\Support\NationalId;
use App\Support\Sheba;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\EmployeeDemoSeeder;
use Database\Seeders\Demo\OrganizationDemoSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class EmployeeFileHardeningTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    private const PDF_BYTES = "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n";

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
        Storage::fake('local');
        Storage::fake('public');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function employeePayload(array $overrides = []): array
    {
        return array_merge([
            'employee_no' => 'EMP-9001',
            'first_name' => 'لیلا',
            'last_name' => 'صادقی',
            'national_id' => '1234567891',
            'hire_date' => '2024-01-15',
            'status' => 'active',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function dependentPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'زهرا احمدی',
            'relation' => 'child',
            'national_id' => '0012345679',
            'birth_date' => '2016-05-10',
            'is_insured' => '1',
        ], $overrides);
    }

    private function uploadPdf(string $name = 'sample.pdf', ?string $content = null): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, $content ?? self::PDF_BYTES);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function employeeWithNationalId(Company $company, string $nationalId, array $attributes = []): Employee
    {
        return Employee::factory()->create(array_merge([
            'company_id' => $company->id,
            'national_id_encrypted' => Crypt::encryptString($nationalId),
            'national_id_hash' => Employee::hashNationalId($nationalId),
            'national_id_last4' => substr($nationalId, -4),
        ], $attributes));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeDocumentRecord(
        Employee $employee,
        string $path,
        ?string $storedBytes = null,
        string $originalName = 'sample.pdf',
        array $overrides = [],
    ): Document {
        if ($storedBytes !== null) {
            Storage::disk('local')->put($path, $storedBytes);
        }

        return Document::create(array_merge([
            'company_id' => $employee->company_id,
            'employee_id' => $employee->id,
            'uploaded_by' => null,
            'type' => 'id_card',
            'title' => 'مدرک',
            'original_name' => $originalName,
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen(self::PDF_BYTES),
            'path' => $path,
            'file_hash' => hash('sha256', self::PDF_BYTES),
        ], $overrides));
    }

    public function test_employee_search_uses_post_and_keeps_national_id_out_of_urls_html_and_session_criteria(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $nid = '0012345679';

        $this->employeeWithNationalId($company, $nid, [
            'employee_no' => 'EMP-TARGET',
            'first_name' => 'سارا',
            'last_name' => 'هدف',
            'status' => 'active',
        ]);
        $this->makeEmployee($company, [
            'employee_no' => 'EMP-OTHER',
            'first_name' => 'رضا',
            'last_name' => 'غیرهدف',
            'status' => 'suspended',
        ]);

        $route = app('router')->getRoutes()->getByName('employees.search');
        $this->assertNotNull($route);
        $this->assertContains('POST', $route->methods());
        $this->assertNotContains('GET', $route->methods());

        $ignoredGet = $this->actingAs($owner)->get('/employees?q='.$nid);
        $ignoredGet->assertOk()
            ->assertSee('سارا هدف')
            ->assertSee('رضا غیرهدف')
            ->assertDontSee($nid);
        $this->assertNull(session('employees.search'));

        $post = $this->actingAs($owner)->post('/employees/search', [
            'q' => $nid,
            'status' => 'active',
        ]);
        $post->assertRedirect(route('employees.index', ['f' => 1]));
        $location = (string) $post->headers->get('Location');
        $this->assertStringEndsWith('/employees?f=1', $location);
        $this->assertStringNotContainsString($nid, $location);
        $post->assertSessionHas('employees.search', [
            'term' => '',
            'national_id_hash' => Employee::hashNationalId($nid),
            'status' => 'active',
        ]);
        $sessionData = session()->all();
        unset($sessionData['_previous']);
        $sessionDump = json_encode($sessionData, JSON_UNESCAPED_UNICODE);
        $this->assertIsString($sessionDump);
        $this->assertStringNotContainsString($nid, $sessionDump);

        $list = $this->actingAs($owner)->get('/employees?f=1');
        $list->assertOk()
            ->assertSee('سارا هدف')
            ->assertDontSee('رضا غیرهدف')
            ->assertDontSee($nid)
            ->assertSee('value=""', false);
        $html = (string) $list->getContent();
        $this->assertMatchesRegularExpression('/<form[^>]*method="POST"[^>]*action="[^"]*employees\/search"[^>]*>/', $html);
        $this->assertStringNotContainsString('value="'.$nid.'"', $html);

        $page = $this->actingAs($owner)->get('/employees?page=1');
        $page->assertOk()
            ->assertSee('سارا هدف')
            ->assertDontSee('رضا غیرهدف');
        $this->assertSame(Employee::hashNationalId($nid), session('employees.search.national_id_hash'));

        $all = $this->actingAs($owner)->get('/employees');
        $all->assertOk()
            ->assertSee('سارا هدف')
            ->assertSee('رضا غیرهدف');
        $this->assertNull(session('employees.search'));

        $termPost = $this->actingAs($owner)->post('/employees/search', [
            'q' => 'EMP-TARGET',
            'status' => 'active',
        ]);
        $termPost->assertRedirect(route('employees.index', ['f' => 1]));
        $this->assertSame([
            'term' => 'EMP-TARGET',
            'national_id_hash' => '',
            'status' => 'active',
        ], session('employees.search'));

        $clear = $this->actingAs($owner)->post('/employees/search', ['clear' => 1]);
        $clear->assertRedirect(route('employees.index', ['f' => 1]));
        $this->assertNull(session('employees.search'));

        $invalid = $this->actingAs($owner)->post('/employees/search', [
            'q' => str_repeat('a', 151),
            'status' => 'bogus',
        ]);
        $invalid->assertSessionHasErrors(['q', 'status']);

        for ($i = 1; $i <= 16; $i++) {
            $this->makeEmployee($company, [
                'employee_no' => sprintf('EMP-PAGE-%02d', $i),
                'first_name' => 'کارمند',
                'last_name' => 'صفحه',
                'status' => 'active',
            ]);
        }

        $paginatedGet = $this->actingAs($owner)->get('/employees?q='.$nid);
        $paginatedGet->assertOk()
            ->assertDontSee($nid)
            ->assertDontSee('q=');
        $paginatedGetHtml = (string) $paginatedGet->getContent();
        $this->assertMatchesRegularExpression('/href="[^"]*\?page=2"/', $paginatedGetHtml);

        $this->actingAs($owner)->post('/employees/search', [
            'q' => 'EMP-PAGE',
            'status' => 'active',
        ])->assertRedirect(route('employees.index', ['f' => 1]));

        $paginatedFiltered = $this->actingAs($owner)->get('/employees?f=1&q='.$nid);
        $paginatedFiltered->assertOk()
            ->assertSee('کارمند صفحه')
            ->assertDontSee('نتیجه‌ای یافت نشد')
            ->assertDontSee($nid)
            ->assertDontSee('q=');
        $paginatedFilteredHtml = (string) $paginatedFiltered->getContent();
        $this->assertMatchesRegularExpression('/href="[^"]*\?f=1&amp;page=2"/', $paginatedFilteredHtml);
        $this->assertDoesNotMatchRegularExpression('/href="[^"]*q=/', $paginatedFilteredHtml);
    }

    public function test_employee_search_finds_by_national_id_using_hashed_criteria(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $nid = '0012345679';

        $this->employeeWithNationalId($company, $nid, [
            'employee_no' => 'EMP-SEARCH',
            'first_name' => 'مینا',
            'last_name' => 'جستجو',
            'status' => 'active',
        ]);
        $this->employeeWithNationalId($company, '1234567891', [
            'employee_no' => 'EMP-OTHER',
            'first_name' => 'سعید',
            'last_name' => 'دیگری',
            'status' => 'active',
        ]);

        $persianPost = $this->actingAs($owner)->post('/employees/search', [
            'q' => '۰۰۱۲۳۴۵۶۷۹',
        ]);
        $persianPost->assertRedirect(route('employees.index', ['f' => 1]));
        $persianPost->assertSessionHas('employees.search', [
            'term' => '',
            'national_id_hash' => Employee::hashNationalId($nid),
            'status' => '',
        ]);

        $list = $this->actingAs($owner)->get('/employees?f=1');
        $list->assertOk()
            ->assertSee('مینا جستجو')
            ->assertDontSee('سعید دیگری')
            ->assertDontSee($nid)
            ->assertDontSee('۰۰۱۲۳۴۵۶۷۹');

        $dashedPost = $this->actingAs($owner)->post('/employees/search', [
            'q' => '001-234-5679',
        ]);
        $dashedPost->assertSessionHas('employees.search.national_id_hash', Employee::hashNationalId($nid));
        $this->actingAs($owner)->get('/employees?f=1')
            ->assertOk()
            ->assertSee('مینا جستجو')
            ->assertDontSee('سعید دیگری');

        $this->actingAs($owner)->post('/employees/search', ['q' => '0013542419'])
            ->assertSessionHas('employees.search.national_id_hash', Employee::hashNationalId('0013542419'));
        $empty = $this->actingAs($owner)->get('/employees?f=1');
        $empty->assertOk()
            ->assertSee('نتیجه‌ای یافت نشد')
            ->assertDontSee('مینا جستجو')
            ->assertDontSee('سعید دیگری');
    }

    public function test_employee_search_is_throttled_and_requires_view_permission(): void
    {
        $company = $this->makeCompany();
        $roleless = User::factory()->create([
            'company_id' => $company->id,
            'status' => 'active',
        ]);

        $this->actingAs($roleless)->get('/employees')->assertForbidden();
        $this->actingAs($roleless)->post('/employees/search', ['q' => 'x'])->assertForbidden();

        $route = app('router')->getRoutes()->getByName('employees.search');
        $this->assertNotNull($route);
        $this->assertContains('throttle:10,1', $route->gatherMiddleware());

        $owner = $this->makeUser($company, 'owner');

        for ($i = 0; $i < 10; $i++) {
            $response = $this->actingAs($owner)->post('/employees/search', ['q' => 'x']);
            $this->assertSame(302, $response->getStatusCode());
        }

        $this->actingAs($owner)->post('/employees/search', ['q' => 'x'])->assertStatus(429);
    }

    public function test_employee_store_and_update_routes_are_throttled(): void
    {
        $throttledRoutes = [
            'employees.search',
            'employees.store',
            'employees.update',
            'dependents.store',
            'dependents.update',
            'dependents.destroy',
            'documents.store',
        ];

        foreach ($throttledRoutes as $routeName) {
            $route = app('router')->getRoutes()->getByName($routeName);
            $this->assertNotNull($route, "Missing route {$routeName}");
            $this->assertContains('throttle:10,1', $route->gatherMiddleware(), "Missing throttle on {$routeName}");
        }

        $companyA = $this->makeCompany();
        $ownerStore = $this->makeUser($companyA, 'owner');

        for ($i = 0; $i < 10; $i++) {
            $response = $this->actingAs($ownerStore)->post('/employees', []);
            $this->assertSame(302, $response->getStatusCode());
        }
        $this->actingAs($ownerStore)->post('/employees', [])->assertStatus(429);

        $companyB = $this->makeCompany();
        $ownerUpdate = $this->makeUser($companyB, 'owner');
        $employee = $this->makeEmployee($companyB);

        for ($i = 0; $i < 10; $i++) {
            $response = $this->actingAs($ownerUpdate)->put("/employees/{$employee->id}", []);
            $this->assertSame(302, $response->getStatusCode());
        }
        $this->actingAs($ownerUpdate)->put("/employees/{$employee->id}", [])->assertStatus(429);
    }

    public function test_duplicate_bank_account_and_sheba_are_rejected_per_company_with_persian_messages(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $bank = '0123456789001';
        $sheba = 'IR820540102680020817909002';

        $this->actingAs($owner)->post('/employees', $this->employeePayload([
            'employee_no' => 'EMP-BANK-1',
            'national_id' => '1234567891',
            'bank_name' => 'بانک ملی ایران',
            'bank_account' => $bank,
            'sheba' => $sheba,
        ]))->assertSessionDoesntHaveErrors();

        $duplicateBank = $this->actingAs($owner)->post('/employees', $this->employeePayload([
            'employee_no' => 'EMP-BANK-2',
            'national_id' => '0012345679',
            'bank_account' => $bank,
        ]));
        $duplicateBank->assertSessionHasErrors('bank_account');
        $this->assertSame(
            'این شماره حساب در این شرکت برای کارمند دیگری ثبت شده است.',
            session('errors')->first('bank_account'),
        );

        $duplicateSheba = $this->actingAs($owner)->post('/employees', $this->employeePayload([
            'employee_no' => 'EMP-BANK-3',
            'national_id' => '0013542419',
            'bank_account' => '5555444433332222',
            'sheba' => $sheba,
        ]));
        $duplicateSheba->assertSessionHasErrors('sheba');
        $this->assertSame(
            'این شماره شبا در این شرکت برای کارمند دیگری ثبت شده است.',
            session('errors')->first('sheba'),
        );

        $this->assertDatabaseCount('employees', 1);
        $this->assertDatabaseMissing('employees', ['employee_no' => 'EMP-BANK-2']);
        $this->assertDatabaseMissing('employees', ['employee_no' => 'EMP-BANK-3']);
    }

    public function test_bank_and_sheba_duplicates_are_allowed_in_other_company_and_update_ignores_self(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $ownerA = $this->makeUser($companyA, 'owner');
        $ownerB = $this->makeUser($companyB, 'owner');

        $employeeA1 = Employee::factory()->withBankDetails()->create([
            'company_id' => $companyA->id,
            'employee_no' => 'EMP-A1',
            'status' => 'active',
        ]);
        $employeeA2 = $this->makeEmployee($companyA, [
            'employee_no' => 'EMP-A2',
            'first_name' => 'دوم',
            'last_name' => 'شرکت',
        ]);

        $bank = $employeeA1->full_bank_account;
        $sheba = $employeeA1->full_sheba;
        $this->assertNotNull($bank);
        $this->assertNotNull($sheba);

        $otherCompany = $this->actingAs($ownerB)->post('/employees', $this->employeePayload([
            'employee_no' => 'EMP-B1',
            'national_id' => '0012345679',
            'bank_name' => 'بانک دیگر',
            'bank_account' => $bank,
            'sheba' => $sheba,
        ]));
        $otherCompany->assertSessionDoesntHaveErrors();

        $employeeB1 = Employee::withoutGlobalScopes()
            ->where('company_id', $companyB->id)
            ->where('employee_no', 'EMP-B1')
            ->firstOrFail();
        $this->assertSame($bank, $employeeB1->full_bank_account);
        $this->assertSame($sheba, $employeeB1->full_sheba);

        $updatePayload = [
            'employee_no' => 'EMP-A2',
            'first_name' => 'دوم',
            'last_name' => 'شرکت',
            'national_id' => '',
            'hire_date' => $employeeA2->hire_date->format('Y-m-d'),
            'status' => 'active',
            'bank_account' => $bank,
            'sheba' => $sheba,
        ];

        $duplicateUpdate = $this->actingAs($ownerA)->put("/employees/{$employeeA2->id}", $updatePayload);
        $duplicateUpdate->assertSessionHasErrors('bank_account');
        $this->assertSame(
            'این شماره حساب در این شرکت برای کارمند دیگری ثبت شده است.',
            session('errors')->first('bank_account'),
        );
        $this->assertNull($employeeA2->fresh()->full_bank_account);

        $duplicateShebaUpdate = $this->actingAs($ownerA)->put("/employees/{$employeeA2->id}", array_merge($updatePayload, [
            'bank_account' => '5555444433332222',
        ]));
        $duplicateShebaUpdate->assertSessionHasErrors('sheba');
        $this->assertSame(
            'این شماره شبا در این شرکت برای کارمند دیگری ثبت شده است.',
            session('errors')->first('sheba'),
        );
        $this->assertNull($employeeA2->fresh()->full_sheba);

        $selfUpdate = $this->actingAs($ownerA)->put("/employees/{$employeeA1->id}", [
            'employee_no' => $employeeA1->employee_no,
            'first_name' => 'نام تازه',
            'last_name' => $employeeA1->last_name,
            'national_id' => '',
            'hire_date' => $employeeA1->hire_date->format('Y-m-d'),
            'status' => 'active',
            'bank_name' => 'بانک تازه',
            'bank_account' => $bank,
            'sheba' => $sheba,
        ]);
        $selfUpdate->assertSessionDoesntHaveErrors();

        $freshA1 = $employeeA1->fresh();
        $this->assertSame('نام تازه', $freshA1->first_name);
        $this->assertSame($bank, $freshA1->full_bank_account);
        $this->assertSame($sheba, $freshA1->full_sheba);
    }

    public function test_employee_status_transition_matrix_and_terminated_cannot_reopen(): void
    {
        $company = $this->makeCompany();
        $service = app(EmployeeService::class);
        $base = [
            'employee_no' => 'EMP-T1',
            'first_name' => 'ماتریس',
            'last_name' => 'وضعیت',
            'national_id' => '1234567891',
            'hire_date' => '2024-01-15',
            'status' => 'active',
        ];

        $employee = $service->create($company->id, $base);
        $employee = $service->update($employee, ['status' => 'active']);
        $this->assertSame('active', $employee->status);

        $employee = $service->update($employee, ['status' => 'suspended']);
        $this->assertSame('suspended', $employee->status);

        $employee = $service->update($employee, ['status' => 'active']);
        $this->assertSame('active', $employee->status);

        $employee = $service->update($employee, [
            'status' => 'terminated',
            'termination_date' => '2024-06-30',
        ]);
        $this->assertSame('terminated', $employee->status);

        $employee = $service->update($employee, [
            'status' => 'terminated',
            'termination_date' => '2024-06-30',
        ]);
        $this->assertSame('terminated', $employee->status);

        $refusal = 'پروندهٔ پایان‌همکاری‌شده قابل بازگشایی نیست؛ تغییر وضعیت به فعال یا معلق مجاز نیست.';

        try {
            $service->update($employee, ['status' => 'active']);
            $this->fail('terminated -> active must be refused.');
        } catch (ValidationException $exception) {
            $this->assertSame($refusal, $exception->errors()['status'][0]);
        }
        $this->assertSame('terminated', $employee->fresh()->status);

        try {
            $service->update($employee, ['status' => 'suspended']);
            $this->fail('terminated -> suspended must be refused.');
        } catch (ValidationException $exception) {
            $this->assertSame($refusal, $exception->errors()['status'][0]);
        }
        $this->assertSame('terminated', $employee->fresh()->status);

        $suspended = $service->create($company->id, array_merge($base, [
            'employee_no' => 'EMP-T2',
            'national_id' => '0012345679',
            'status' => 'suspended',
        ]));
        $suspended = $service->update($suspended, [
            'status' => 'terminated',
            'termination_date' => '2024-06-30',
        ]);
        $this->assertSame('terminated', $suspended->status);

        $owner = $this->makeUser($company, 'owner');
        $httpEmployee = $this->makeEmployee($company, [
            'employee_no' => 'EMP-T3',
            'status' => 'terminated',
            'termination_date' => '2024-06-30',
        ]);
        $auditCount = DB::table('audit_logs')->count();

        $response = $this->actingAs($owner)->put("/employees/{$httpEmployee->id}", [
            'employee_no' => 'EMP-T3',
            'first_name' => $httpEmployee->first_name,
            'last_name' => $httpEmployee->last_name,
            'national_id' => '',
            'hire_date' => $httpEmployee->hire_date->format('Y-m-d'),
            'status' => 'active',
            'termination_date' => '',
        ]);
        $response->assertSessionHasErrors('status');
        $this->assertSame($refusal, session('errors')->first('status'));
        $this->assertSame('terminated', $httpEmployee->fresh()->status);
        $this->assertSame($auditCount, DB::table('audit_logs')->count());
    }

    public function test_termination_date_required_only_for_terminated_and_not_before_hire_date(): void
    {
        $company = $this->makeCompany();
        $service = app(EmployeeService::class);
        $base = [
            'employee_no' => 'EMP-D1',
            'first_name' => 'تاریخ',
            'last_name' => 'پایان',
            'national_id' => '1234567891',
            'hire_date' => '2024-01-15',
            'status' => 'active',
        ];

        try {
            $service->create($company->id, array_merge($base, ['termination_date' => '2024-06-30']));
            $this->fail('active with termination_date must be refused.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'تاریخ پایان همکاری فقط برای وضعیت «پایان همکاری» مجاز است.',
                $exception->errors()['termination_date'][0],
            );
        }

        try {
            $service->create($company->id, array_merge($base, [
                'employee_no' => 'EMP-D2',
                'national_id' => '0012345679',
                'status' => 'suspended',
                'termination_date' => '2024-06-30',
            ]));
            $this->fail('suspended with termination_date must be refused.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'تاریخ پایان همکاری فقط برای وضعیت «پایان همکاری» مجاز است.',
                $exception->errors()['termination_date'][0],
            );
        }

        try {
            $service->create($company->id, array_merge($base, [
                'status' => 'terminated',
            ]));
            $this->fail('terminated without termination_date must be refused.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'برای وضعیت «پایان همکاری»، ثبت تاریخ پایان همکاری الزامی است.',
                $exception->errors()['termination_date'][0],
            );
        }

        try {
            $service->create($company->id, array_merge($base, [
                'status' => 'terminated',
                'termination_date' => '2023-12-31',
            ]));
            $this->fail('termination_date before hire_date must be refused.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'تاریخ پایان همکاری نمی‌تواند قبل از تاریخ استخدام باشد.',
                $exception->errors()['termination_date'][0],
            );
        }

        $terminated = $service->create($company->id, array_merge($base, [
            'employee_no' => 'EMP-D3',
            'status' => 'terminated',
            'termination_date' => '2024-06-30',
        ]));
        $this->assertSame('terminated', $terminated->status);
        $this->assertSame('2024-06-30', $terminated->termination_date?->format('Y-m-d'));

        $active = $service->create($company->id, array_merge($base, [
            'employee_no' => 'EMP-D4',
            'national_id' => '0013542419',
        ]));

        try {
            $service->update($active, ['status' => 'terminated']);
            $this->fail('update to terminated without termination_date must be refused.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'برای وضعیت «پایان همکاری»، ثبت تاریخ پایان همکاری الزامی است.',
                $exception->errors()['termination_date'][0],
            );
        }

        try {
            $service->update($active, ['status' => 'active', 'termination_date' => '2024-06-30']);
            $this->fail('active update with termination_date must be refused.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'تاریخ پایان همکاری فقط برای وضعیت «پایان همکاری» مجاز است.',
                $exception->errors()['termination_date'][0],
            );
        }

        try {
            $service->update($terminated, [
                'status' => 'terminated',
                'termination_date' => '2023-12-31',
            ]);
            $this->fail('termination_date before hire_date must be refused.');
        } catch (ValidationException $exception) {
            $this->assertSame(
                'تاریخ پایان همکاری نمی‌تواند قبل از تاریخ استخدام باشد.',
                $exception->errors()['termination_date'][0],
            );
        }

        $unchanged = $service->update($terminated, [
            'status' => 'terminated',
            'termination_date' => '2024-06-30',
        ]);
        $this->assertSame('terminated', $unchanged->status);

        $owner = $this->makeUser($company, 'owner');
        $httpTerminated = $this->actingAs($owner)->post('/employees', $this->employeePayload([
            'employee_no' => 'EMP-D5',
            'national_id' => '0012345679',
            'status' => 'terminated',
        ]));
        $httpTerminated->assertSessionHasErrors('termination_date');
        $this->assertSame(
            'برای وضعیت «پایان همکاری»، ثبت تاریخ پایان همکاری الزامی است.',
            session('errors')->first('termination_date'),
        );
    }

    public function test_employee_status_change_audit_remains_status_only_and_allowlisted(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $employee = Employee::factory()->withBankDetails()->create([
            'company_id' => $company->id,
            'employee_no' => 'EMP-AUDIT',
            'first_name' => 'اولیه',
            'status' => 'active',
        ]);
        $nationalId = $employee->full_national_id;
        $bank = $employee->full_bank_account;
        $sheba = $employee->full_sheba;
        $this->assertNotNull($nationalId);
        $this->assertNotNull($bank);
        $this->assertNotNull($sheba);

        $response = $this->actingAs($owner)->put("/employees/{$employee->id}", [
            'employee_no' => 'EMP-AUDIT',
            'first_name' => 'ثانویه',
            'last_name' => $employee->last_name,
            'national_id' => '',
            'hire_date' => $employee->hire_date->format('Y-m-d'),
            'status' => 'suspended',
            'bank_name' => 'بانک تازه',
            'bank_account' => $bank,
            'sheba' => $sheba,
        ]);
        $response->assertSessionDoesntHaveErrors();

        $updatedLog = DB::table('audit_logs')
            ->where('action', 'employee.updated')
            ->where('entity_id', $employee->id)
            ->first();
        $statusLog = DB::table('audit_logs')
            ->where('action', 'employee.status_changed')
            ->where('entity_id', $employee->id)
            ->first();
        $this->assertNotNull($updatedLog);
        $this->assertNotNull($statusLog);

        $expectedUpdatedKeys = [
            'employee_no', 'first_name', 'last_name', 'status', 'hire_date', 'termination_date',
            'bank_name', 'bank_account_last4', 'sheba_last4',
        ];
        sort($expectedUpdatedKeys);

        foreach ([$updatedLog->before_json, $updatedLog->after_json] as $json) {
            $decoded = json_decode((string) $json, true);
            $this->assertIsArray($decoded);
            $keys = array_keys($decoded);
            sort($keys);
            $this->assertSame($expectedUpdatedKeys, $keys);
        }

        $before = json_decode((string) $updatedLog->before_json, true);
        $after = json_decode((string) $updatedLog->after_json, true);
        $this->assertSame('active', $before['status']);
        $this->assertSame('suspended', $after['status']);
        $this->assertSame('ثانویه', $after['first_name']);
        $combined = (string) $updatedLog->before_json.' '.(string) $updatedLog->after_json;
        $this->assertStringNotContainsString($nationalId, $combined);
        $this->assertStringNotContainsString($bank, $combined);
        $this->assertStringNotContainsString($sheba, $combined);
        $this->assertStringContainsString(substr($bank, -4), (string) $updatedLog->after_json);

        $statusBefore = json_decode((string) $statusLog->before_json, true);
        $statusAfter = json_decode((string) $statusLog->after_json, true);
        $this->assertSame(['status' => 'active'], $statusBefore);
        $this->assertSame(['status' => 'suspended'], $statusAfter);
        $this->assertSame(['status'], array_keys($statusBefore));
        $this->assertSame(['status'], array_keys($statusAfter));
        $this->assertSame('active', $statusBefore['status']);
        $this->assertSame('suspended', $statusAfter['status']);

        $second = $this->makeEmployee($company, [
            'employee_no' => 'EMP-NOAUDIT',
            'status' => 'active',
        ]);
        $this->assertSame(0, DB::table('audit_logs')->where('entity_id', $second->id)->count());

        try {
            app(EmployeeService::class)->update($second, ['status' => 'terminated']);
            $this->fail('Invalid update must not emit audit rows.');
        } catch (ValidationException) {
            // Expected.
        }

        $this->assertSame(0, DB::table('audit_logs')->where('entity_id', $second->id)->count());
    }

    public function test_employee_is_active_on_respects_status_hire_and_termination_dates(): void
    {
        $company = $this->makeCompany();
        $service = app(EmployeeService::class);

        $active = $this->makeEmployee($company, [
            'status' => 'active',
            'hire_date' => '2024-01-15',
            'termination_date' => null,
        ]);
        $this->assertTrue($service->isActiveOn($active, CarbonImmutable::parse('2024-01-15')));
        $this->assertTrue($service->isActiveOn($active, CarbonImmutable::parse('2024-06-01 23:59:59')));
        $this->assertFalse($service->isActiveOn($active, CarbonImmutable::parse('2024-01-14')));

        $activeWithEnd = $this->makeEmployee($company, [
            'status' => 'active',
            'hire_date' => '2024-01-15',
            'termination_date' => '2024-06-30',
        ]);
        $this->assertTrue($service->isActiveOn($activeWithEnd, CarbonImmutable::parse('2024-01-15')));
        $this->assertTrue($service->isActiveOn($activeWithEnd, CarbonImmutable::parse('2024-06-30')));
        $this->assertFalse($service->isActiveOn($activeWithEnd, CarbonImmutable::parse('2024-07-01')));

        $suspended = $this->makeEmployee($company, [
            'status' => 'suspended',
            'hire_date' => '2024-01-15',
            'termination_date' => null,
        ]);
        $this->assertFalse($service->isActiveOn($suspended, CarbonImmutable::parse('2024-03-01')));

        $terminated = $this->makeEmployee($company, [
            'status' => 'terminated',
            'hire_date' => '2024-01-15',
            'termination_date' => '2024-06-30',
        ]);
        $this->assertFalse($service->isActiveOn($terminated, CarbonImmutable::parse('2024-03-01')));
        $this->assertFalse($service->isActiveOn($terminated, CarbonImmutable::parse('2024-06-30')));
    }

    public function test_dependent_national_id_hash_is_domain_separated_and_unique_per_company(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $plain = '0012345679';
        $key = (string) config('privacy.national_id_hash_key');
        $expected = hash_hmac('sha256', 'dependent-national-id:'.$plain, $key);

        $this->assertSame(10, Dependent::MAX_PER_EMPLOYEE);
        $this->assertSame($expected, Dependent::hashNationalId($plain));
        $this->assertSame($expected, Dependent::hashNationalId('۰۰۱۲۳۴۵۶۷۹'));
        $this->assertNotSame(Employee::hashNationalId($plain), Dependent::hashNationalId($plain));

        $service = app(DependentService::class);
        $employeeA = $this->makeEmployee($companyA);
        $employeeB = $this->makeEmployee($companyB);

        $dependentA = $service->create($employeeA, $this->dependentPayload(['national_id' => $plain]));
        $rawA = DB::table('dependents')->where('id', $dependentA->id)->first();
        $this->assertNotNull($rawA);
        $this->assertSame($expected, $rawA->national_id_hash);
        $this->assertNotSame($plain, $rawA->national_id_encrypted);
        $this->assertSame($plain, Crypt::decryptString((string) $rawA->national_id_encrypted));
        $this->assertSame('5679', $rawA->national_id_last4);

        $dependentB = $service->create($employeeB, $this->dependentPayload([
            'name' => 'وابستهٔ شرکت دوم',
            'national_id' => $plain,
        ]));
        $this->assertSame(
            $expected,
            DB::table('dependents')->where('id', $dependentB->id)->value('national_id_hash'),
        );

        $this->expectException(QueryException::class);

        $duplicate = new Dependent([
            'company_id' => $companyA->id,
            'employee_id' => $employeeA->id,
            'name' => 'وابستهٔ تکراری',
            'relation' => 'child',
            'is_insured' => false,
        ]);
        $duplicate->setNationalId($plain);
        $duplicate->save();
    }

    public function test_dependent_duplicate_national_id_excludes_self_and_allows_other_company(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $ownerA = $this->makeUser($companyA, 'owner');
        $ownerB = $this->makeUser($companyB, 'owner');
        $employee1 = $this->makeEmployee($companyA, ['employee_no' => 'EMP-DEP-1']);
        $employee2 = $this->makeEmployee($companyA, ['employee_no' => 'EMP-DEP-2']);
        $employeeB = $this->makeEmployee($companyB, ['employee_no' => 'EMP-DEP-B']);
        $nid = '0012345679';
        $otherNid = '1234567891';
        $duplicateMessage = 'کد ملی واردشده برای وابستهٔ دیگری در این شرکت ثبت شده است.';

        $this->actingAs($ownerA)->post("/employees/{$employee1->id}/dependents", $this->dependentPayload([
            'name' => 'وابستهٔ یکم',
            'national_id' => $nid,
        ]))->assertSessionDoesntHaveErrors();
        $dependent1 = Dependent::withoutGlobalScopes()
            ->where('employee_id', $employee1->id)
            ->where('name', 'وابستهٔ یکم')
            ->firstOrFail();

        $duplicateSameEmployee = $this->actingAs($ownerA)->post("/employees/{$employee1->id}/dependents", $this->dependentPayload([
            'name' => 'وابستهٔ تکراری',
            'national_id' => $nid,
        ]));
        $duplicateSameEmployee->assertSessionHasErrors('national_id');
        $this->assertSame($duplicateMessage, session('errors')->first('national_id'));

        $duplicateOtherEmployee = $this->actingAs($ownerA)->post("/employees/{$employee2->id}/dependents", $this->dependentPayload([
            'name' => 'وابستهٔ شرکت',
            'national_id' => $nid,
        ]));
        $duplicateOtherEmployee->assertSessionHasErrors('national_id');
        $this->assertSame($duplicateMessage, session('errors')->first('national_id'));

        $this->actingAs($ownerA)->post("/employees/{$employee2->id}/dependents", $this->dependentPayload([
            'name' => 'وابستهٔ دوم',
            'national_id' => $otherNid,
        ]))->assertSessionDoesntHaveErrors();
        $dependent2 = Dependent::withoutGlobalScopes()
            ->where('employee_id', $employee2->id)
            ->where('name', 'وابستهٔ دوم')
            ->firstOrFail();

        $conflictUpdate = $this->actingAs($ownerA)->put(
            "/employees/{$employee2->id}/dependents/{$dependent2->id}",
            $this->dependentPayload(['name' => 'وابستهٔ دوم', 'national_id' => $nid]),
        );
        $conflictUpdate->assertSessionHasErrors('national_id');
        $this->assertSame($duplicateMessage, session('errors')->first('national_id'));

        $selfUpdate = $this->actingAs($ownerA)->put(
            "/employees/{$employee1->id}/dependents/{$dependent1->id}",
            $this->dependentPayload(['name' => 'وابستهٔ یکم ویرایش', 'national_id' => $nid]),
        );
        $selfUpdate->assertSessionDoesntHaveErrors();
        $fresh1 = $dependent1->fresh();
        $this->assertSame('وابستهٔ یکم ویرایش', $fresh1->name);
        $this->assertSame($nid, $fresh1->full_national_id);

        $blankUpdate = $this->actingAs($ownerA)->put(
            "/employees/{$employee1->id}/dependents/{$dependent1->id}",
            $this->dependentPayload(['name' => 'وابستهٔ یکم نهایی', 'national_id' => '']),
        );
        $blankUpdate->assertSessionDoesntHaveErrors();
        $freshBlank = $dependent1->fresh();
        $this->assertSame('وابستهٔ یکم نهایی', $freshBlank->name);
        $this->assertSame($nid, $freshBlank->full_national_id);
        $this->assertSame(
            Dependent::hashNationalId($nid),
            DB::table('dependents')->where('id', $dependent1->id)->value('national_id_hash'),
        );

        $this->actingAs($ownerB)->post("/employees/{$employeeB->id}/dependents", $this->dependentPayload([
            'name' => 'وابستهٔ شرکت دوم',
            'national_id' => $nid,
        ]))->assertSessionDoesntHaveErrors();

        $this->assertDatabaseHas('dependents', [
            'company_id' => $companyB->id,
            'employee_id' => $employeeB->id,
            'national_id_hash' => Dependent::hashNationalId($nid),
        ]);
    }

    public function test_dependent_cap_allows_ten_and_rejects_eleventh_with_dependents_error(): void
    {
        $company = $this->makeCompany();
        $employeeA = $this->makeEmployee($company);
        $employeeB = $this->makeEmployee($company);
        $employeeOtherCompany = $this->makeEmployee($this->makeCompany());
        $service = app(DependentService::class);

        for ($i = 1; $i <= 10; $i++) {
            $service->create($employeeA, $this->dependentPayload([
                'name' => "وابسته {$i}",
                'national_id' => null,
            ]));
        }
        $this->assertSame(10, Dependent::withoutGlobalScopes()->where('employee_id', $employeeA->id)->count());

        try {
            $service->create($employeeA, $this->dependentPayload([
                'name' => 'یازدهم',
                'national_id' => null,
            ]));
            $this->fail('11th dependent must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('dependents', $exception->errors());
            $this->assertSame(
                'حداکثر ۱۰ وابسته برای هر کارمند قابل ثبت است.',
                $exception->errors()['dependents'][0],
            );
        }
        $this->assertSame(10, Dependent::withoutGlobalScopes()->where('employee_id', $employeeA->id)->count());

        $service->create($employeeB, $this->dependentPayload([
            'name' => 'وابستهٔ کارمند دوم',
            'national_id' => null,
        ]));
        $this->assertSame(1, Dependent::withoutGlobalScopes()->where('employee_id', $employeeB->id)->count());

        $service->create($employeeOtherCompany, $this->dependentPayload([
            'name' => 'وابستهٔ شرکت دیگر',
            'national_id' => null,
        ]));
        $this->assertSame(1, Dependent::withoutGlobalScopes()->where('employee_id', $employeeOtherCompany->id)->count());
    }

    public function test_dependent_form_never_re_renders_national_id_and_renders_cap_error(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $service = app(DependentService::class);
        $employeeDuplicate = $this->makeEmployee($company, ['employee_no' => 'EMP-DUP']);
        $duplicateNid = '0012345679';
        $duplicateMessage = 'کد ملی واردشده برای وابستهٔ دیگری در این شرکت ثبت شده است.';

        $service->create($employeeDuplicate, $this->dependentPayload([
            'name' => 'وابستهٔ موجود',
            'national_id' => $duplicateNid,
        ]));

        $duplicateResponse = $this->actingAs($owner)
            ->from("/employees/{$employeeDuplicate->id}")
            ->post("/employees/{$employeeDuplicate->id}/dependents", $this->dependentPayload([
                'name' => 'وابستهٔ تکراری',
                'national_id' => $duplicateNid,
            ]));
        $duplicateResponse->assertRedirect("/employees/{$employeeDuplicate->id}");
        $this->assertSame(
            $duplicateNid,
            $this->app['session.store']->get('_old_input')['national_id'] ?? null,
        );

        $duplicateShow = $this->actingAs($owner)->get("/employees/{$employeeDuplicate->id}");
        $duplicateShow->assertOk()
            ->assertSee($duplicateMessage)
            ->assertDontSee($duplicateNid);

        $employeeCap = $this->makeEmployee($company, ['employee_no' => 'EMP-CAP']);
        for ($i = 1; $i <= 10; $i++) {
            $service->create($employeeCap, $this->dependentPayload([
                'name' => "فرزند {$i}",
                'national_id' => null,
            ]));
        }
        $capNid = '1234567891';
        $capMessage = 'حداکثر ۱۰ وابسته برای هر کارمند قابل ثبت است.';

        $capResponse = $this->actingAs($owner)
            ->from("/employees/{$employeeCap->id}")
            ->post("/employees/{$employeeCap->id}/dependents", $this->dependentPayload([
                'name' => 'فرزند یازدهم',
                'national_id' => $capNid,
            ]));
        $capResponse->assertRedirect("/employees/{$employeeCap->id}");
        $this->assertSame(
            $capNid,
            $this->app['session.store']->get('_old_input')['national_id'] ?? null,
        );
        $this->assertSame(
            $capMessage,
            $this->app['session.store']->get('errors')['default']['messages']['dependents'][0] ?? null,
        );

        $capShow = $this->actingAs($owner)->get("/employees/{$employeeCap->id}");
        $capShow->assertOk()
            ->assertSee($capMessage)
            ->assertDontSee($capNid);
    }

    public function test_document_upload_stores_ciphertext_and_download_decrypts_with_headers_and_audit(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');

        $upload = $this->actingAs($owner)->post("/employees/{$employee->id}/documents", [
            'type' => 'id_card',
            'title' => 'کارت ملی',
            'file' => $this->uploadPdf('national-card.pdf'),
        ]);
        $upload->assertSessionDoesntHaveErrors()
            ->assertRedirect("/employees/{$employee->id}");

        $document = Document::withoutGlobalScopes()->firstOrFail();
        $stored = Storage::disk('local')->get($document->path);
        $this->assertIsString($stored);
        $this->assertNotSame(self::PDF_BYTES, $stored);
        $this->assertSame(self::PDF_BYTES, Crypt::decryptString($stored));
        $this->assertSame([], Storage::disk('public')->allFiles());

        $download = $this->actingAs($owner)
            ->get("/employees/{$employee->id}/documents/{$document->id}/download");
        $download->assertOk();
        $download->assertDownload();
        $download->assertHeader('X-Content-Type-Options', 'nosniff');
        $contentType = (string) $download->headers->get('Content-Type');
        $this->assertStringStartsWith('application/pdf', $contentType);

        $temporaryPath = $download->baseResponse->getFile()->getPathname();
        $this->assertSame(self::PDF_BYTES, file_get_contents($temporaryPath));

        $log = DB::table('audit_logs')
            ->where('action', 'document.downloaded')
            ->where('entity_id', $document->id)
            ->first();
        $this->assertNotNull($log);
        $this->assertSame($company->id, (int) $log->company_id);
        $this->assertSame(
            'دریافت مدرک کارمند',
            AuditMap::all()['actions']['document.downloaded'] ?? null,
        );
    }

    public function test_document_download_audit_payload_is_allowlisted_without_path_content_or_uploader(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');

        $this->actingAs($owner)->post("/employees/{$employee->id}/documents", [
            'type' => 'id_card',
            'title' => 'مدرک محرمانه',
            'file' => $this->uploadPdf('secret-document.pdf'),
        ])->assertSessionDoesntHaveErrors();

        $document = Document::withoutGlobalScopes()->firstOrFail();
        $this->actingAs($owner)
            ->get("/employees/{$employee->id}/documents/{$document->id}/download")
            ->assertOk();

        $log = DB::table('audit_logs')
            ->where('action', 'document.downloaded')
            ->where('entity_id', $document->id)
            ->first();
        $this->assertNotNull($log);

        $after = json_decode((string) $log->after_json, true);
        $this->assertIsArray($after);
        $expectedKeys = [
            'employee_id', 'type', 'title', 'original_name',
            'mime_type', 'size_bytes', 'file_hash',
        ];
        sort($expectedKeys);
        $actualKeys = array_keys($after);
        sort($actualKeys);
        $this->assertSame($expectedKeys, $actualKeys);
        $this->assertSame($document->employee_id, $after['employee_id']);
        $this->assertSame($document->type, $after['type']);
        $this->assertSame('مدرک محرمانه', $after['title']);
        $this->assertSame('secret-document.pdf', $after['original_name']);
        $this->assertSame('application/pdf', $after['mime_type']);
        $this->assertSame(strlen(self::PDF_BYTES), $after['size_bytes']);
        $this->assertSame($document->file_hash, $after['file_hash']);

        $raw = (string) $log->after_json;
        $this->assertStringNotContainsString($document->path, $raw);
        $this->assertStringNotContainsString('uploaded_by', $raw);
        $this->assertStringNotContainsString('%PDF-1.4', $raw);
        $this->assertArrayNotHasKey('path', $after);
        $this->assertArrayNotHasKey('uploaded_by', $after);
    }

    public function test_document_download_rejects_tampered_prefix_traversal_missing_and_corrupt_ciphertext(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $employee = $this->makeEmployee($companyA);
        $owner = $this->makeUser($companyA, 'owner');

        $foreignPrefix = $this->makeDocumentRecord(
            $employee,
            "employee-documents/{$companyB->id}/foreign.pdf",
            Crypt::encryptString(self::PDF_BYTES),
            'foreign.pdf',
        );

        Storage::disk('local')->put('secret.pdf', Crypt::encryptString(self::PDF_BYTES));
        $traversal = $this->makeDocumentRecord(
            $employee,
            "employee-documents/{$companyA->id}/../secret.pdf",
            null,
            'traversal.pdf',
        );

        $missing = $this->makeDocumentRecord(
            $employee,
            "employee-documents/{$companyA->id}/missing.pdf",
            null,
            'missing.pdf',
        );

        $corrupt = $this->makeDocumentRecord(
            $employee,
            "employee-documents/{$companyA->id}/corrupt.pdf",
            self::PDF_BYTES,
            'corrupt.pdf',
        );

        foreach ([$foreignPrefix, $traversal, $missing, $corrupt] as $document) {
            $this->actingAs($owner)
                ->get("/employees/{$employee->id}/documents/{$document->id}/download")
                ->assertNotFound();
        }

        $this->assertSame(
            0,
            DB::table('audit_logs')->where('action', 'document.downloaded')->count(),
        );
    }

    public function test_document_upload_authorizes_via_document_policy(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $hr = $this->makeUser($company, 'hr');
        $accountant = $this->makeUser($company, 'accountant');

        $this->assertTrue(Gate::forUser($hr)->allows('create', Document::class));

        $hrUpload = $this->actingAs($hr)->post("/employees/{$employee->id}/documents", [
            'type' => 'id_card',
            'file' => $this->uploadPdf('hr-upload.pdf'),
        ]);
        $hrUpload->assertSessionDoesntHaveErrors();
        $this->assertSame(1, Document::withoutGlobalScopes()->count());

        $this->actingAs($accountant)->post("/employees/{$employee->id}/documents", [
            'type' => 'id_card',
            'file' => $this->uploadPdf('accountant-upload.pdf'),
        ])->assertForbidden();
        $this->assertSame(1, Document::withoutGlobalScopes()->count());

        Gate::before(function ($user, string $ability, array $arguments) {
            if ($ability === 'create' && ($arguments[0] ?? null) === Document::class) {
                return false;
            }

            return null;
        });

        $this->assertFalse(Gate::forUser($hr)->allows('create', Document::class));

        $denied = $this->actingAs($hr)->post("/employees/{$employee->id}/documents", [
            'type' => 'id_card',
            'file' => $this->uploadPdf('denied.pdf'),
        ]);
        $denied->assertForbidden();
        $this->assertSame(1, Document::withoutGlobalScopes()->count());
    }

    public function test_dependent_policy_view_is_wired_in_employee_show(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $employee = $this->makeEmployee($company, [
            'first_name' => 'کارمند',
            'last_name' => 'نمایش',
        ]);
        $dependent = app(DependentService::class)->create($employee, $this->dependentPayload([
            'name' => 'وابستهٔ پنهان',
            'national_id' => '0012345679',
        ]));

        $this->actingAs($owner)->get('/employees')->assertOk()->assertSee('کارمند نمایش');
        $this->actingAs($owner)->get("/employees/{$employee->id}")
            ->assertOk()
            ->assertSee('وابستگان تحت تکفل')
            ->assertSee('وابستهٔ پنهان');

        Gate::before(function ($user, string $ability, array $arguments) {
            if ($ability === 'view' && (($arguments[0] ?? null) instanceof Dependent)) {
                return false;
            }

            return null;
        });

        $this->assertFalse(Gate::forUser($owner)->allows('view', $dependent));
        $this->actingAs($owner)->get('/employees')->assertOk()->assertSee('کارمند نمایش');
        $this->actingAs($owner)->get("/employees/{$employee->id}")
            ->assertOk()
            ->assertSee('وابستگان تحت تکفل')
            ->assertDontSee('وابستهٔ پنهان');
    }

    public function test_cross_tenant_employee_update_dependent_document_are_not_found(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $ownerA = $this->makeUser($companyA, 'owner');
        $ownerB = $this->makeUser($companyB, 'owner');
        $employeeA = $this->makeEmployee($companyA, ['employee_no' => 'EMP-CROSS-A']);
        $employeeB = $this->makeEmployee($companyB, ['employee_no' => 'EMP-CROSS-B']);

        $dependentB = app(DependentService::class)->create($employeeB, $this->dependentPayload([
            'name' => 'وابستهٔ شرکت ب',
            'national_id' => '0012345679',
        ]));
        $documentB = $this->makeDocumentRecord(
            $employeeB,
            "employee-documents/{$companyB->id}/doc-b.pdf",
            Crypt::encryptString(self::PDF_BYTES),
            'doc-b.pdf',
        );

        $this->actingAs($ownerA)->put(
            "/employees/{$employeeB->id}",
            $this->employeePayload(['employee_no' => 'EMP-CROSS-B', 'national_id' => '1234567891']),
        )->assertNotFound();

        $this->actingAs($ownerA)->post(
            "/employees/{$employeeB->id}/dependents",
            $this->dependentPayload(['name' => 'نفوذی', 'national_id' => '0013542419']),
        )->assertNotFound();

        $this->actingAs($ownerA)->put(
            "/employees/{$employeeA->id}/dependents/{$dependentB->id}",
            $this->dependentPayload(['name' => 'نفوذی', 'national_id' => '0013542419']),
        )->assertNotFound();

        $this->actingAs($ownerA)
            ->delete("/employees/{$employeeA->id}/dependents/{$dependentB->id}")
            ->assertNotFound();

        $this->actingAs($ownerA)->post("/employees/{$employeeB->id}/documents", [
            'type' => 'id_card',
            'file' => $this->uploadPdf('cross.pdf'),
        ])->assertNotFound();

        $this->actingAs($ownerA)
            ->get("/employees/{$employeeA->id}/documents/{$documentB->id}/download")
            ->assertNotFound();
        $this->actingAs($ownerA)
            ->get("/employees/{$employeeB->id}/documents/{$documentB->id}/download")
            ->assertNotFound();

        $this->assertDatabaseMissing('dependents', ['company_id' => $companyA->id]);
        $this->assertDatabaseMissing('documents', ['company_id' => $companyA->id]);

        $accountantA = $this->makeUser($companyA, 'accountant');
        $this->actingAs($accountantA)->post(
            "/employees/{$employeeA->id}/dependents",
            $this->dependentPayload(['name' => 'نفوذی', 'national_id' => '1234567891']),
        )->assertForbidden();
        $this->actingAs($accountantA)->post("/employees/{$employeeA->id}/documents", [
            'type' => 'id_card',
            'file' => $this->uploadPdf('accountant.pdf'),
        ])->assertForbidden();

        $this->assertDatabaseMissing('dependents', ['company_id' => $companyA->id]);
        $this->assertDatabaseMissing('documents', ['company_id' => $companyA->id]);
    }

    public function test_document_policy_delete_remains_false_and_no_delete_route_exists(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $hr = $this->makeUser($company, 'hr');
        $accountant = $this->makeUser($company, 'accountant');
        $employee = $this->makeEmployee($company);
        $document = $this->makeDocumentRecord(
            $employee,
            "employee-documents/{$company->id}/policy.pdf",
            Crypt::encryptString(self::PDF_BYTES),
            'policy.pdf',
        );

        $policy = new DocumentPolicy;
        foreach ([$owner, $hr, $accountant] as $user) {
            $this->assertFalse($policy->delete($user, $document));
            $this->assertFalse(Gate::forUser($user)->allows('delete', $document));
        }

        $this->assertNull(app('router')->getRoutes()->getByName('documents.destroy'));
        $deleteRoutes = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn ($route): bool => in_array('DELETE', $route->methods(), true)
                && str_contains($route->uri(), 'document'))
            ->values();
        $this->assertCount(0, $deleteRoutes);
    }

    public function test_employee_factory_unique_insurance_and_pii_safe_states(): void
    {
        $company = $this->makeCompany();
        $employees = Employee::factory()->count(20)->create(['company_id' => $company->id]);
        $this->assertCount(20, $employees->pluck('insurance_number')->unique());
        $this->assertCount(20, $employees->pluck('employee_no')->unique());

        $employee = Employee::factory()
            ->withBankDetails()
            ->withDependents(3)
            ->withDocument()
            ->terminated()
            ->create(['company_id' => $company->id]);

        $this->assertSame('terminated', $employee->status);
        $this->assertNotNull($employee->termination_date);
        $this->assertSame(now()->toDateString(), $employee->termination_date->format('Y-m-d'));

        $nationalId = $employee->full_national_id;
        $bank = $employee->full_bank_account;
        $sheba = $employee->full_sheba;
        $this->assertNotNull($nationalId);
        $this->assertNotNull($bank);
        $this->assertNotNull($sheba);
        $this->assertMatchesRegularExpression('/^\d{6,20}$/', $bank);
        $this->assertTrue(Sheba::isValid($sheba));

        $rawEmployee = DB::table('employees')->where('id', $employee->id)->first();
        $this->assertNotNull($rawEmployee);
        $this->assertNotSame($bank, $rawEmployee->bank_account_encrypted);
        $this->assertSame($bank, Crypt::decryptString((string) $rawEmployee->bank_account_encrypted));
        $this->assertSame(Employee::hashBankAccount($bank), $rawEmployee->bank_account_hash);
        $this->assertNotSame($sheba, $rawEmployee->sheba_encrypted);
        $this->assertSame($sheba, Crypt::decryptString((string) $rawEmployee->sheba_encrypted));
        $this->assertSame(Employee::hashSheba($sheba), $rawEmployee->sheba_hash);

        $employeeArray = $employee->fresh()->toArray();
        foreach ([
            'national_id_encrypted', 'national_id_hash',
            'bank_account_encrypted', 'bank_account_hash',
            'sheba_encrypted', 'sheba_hash',
        ] as $hidden) {
            $this->assertArrayNotHasKey($hidden, $employeeArray);
        }
        $employeeJson = (string) json_encode($employeeArray, JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString($nationalId, $employeeJson);
        $this->assertStringNotContainsString($bank, $employeeJson);
        $this->assertStringNotContainsString($sheba, $employeeJson);

        $dependents = Dependent::withoutGlobalScopes()
            ->where('employee_id', $employee->id)
            ->orderBy('id')
            ->get();
        $this->assertCount(3, $dependents);
        foreach ($dependents as $dependent) {
            $fullNationalId = $dependent->full_national_id;
            $this->assertNotNull($fullNationalId);
            $rawDependent = DB::table('dependents')->where('id', $dependent->id)->first();
            $this->assertNotNull($rawDependent);
            $this->assertNotSame($fullNationalId, $rawDependent->national_id_encrypted);
            $this->assertSame($fullNationalId, Crypt::decryptString((string) $rawDependent->national_id_encrypted));
            $this->assertSame(Dependent::hashNationalId($fullNationalId), $rawDependent->national_id_hash);
            $this->assertNotSame(Employee::hashNationalId($fullNationalId), $rawDependent->national_id_hash);

            $dependentArray = $dependent->toArray();
            $this->assertArrayNotHasKey('national_id_encrypted', $dependentArray);
            $this->assertArrayNotHasKey('national_id_hash', $dependentArray);
            $this->assertStringNotContainsString(
                $fullNationalId,
                (string) json_encode($dependentArray, JSON_UNESCAPED_UNICODE),
            );
        }

        $documents = Document::withoutGlobalScopes()->where('employee_id', $employee->id)->get();
        $this->assertCount(1, $documents);
        $document = $documents->first();
        $this->assertStringStartsWith("employee-documents/{$company->id}/", $document->path);
        $stored = Storage::disk('local')->get($document->path);
        $this->assertIsString($stored);
        $this->assertNotSame(self::PDF_BYTES, $stored);
        $this->assertSame(self::PDF_BYTES, Crypt::decryptString($stored));
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_s00_employee_demo_seeder_is_executable_with_pii_safe_rows(): void
    {
        $this->seed(OrganizationDemoSeeder::class);
        $this->seed(EmployeeDemoSeeder::class);

        $company = Company::withoutGlobalScopes()
            ->where('national_id', '10101010101')
            ->firstOrFail();
        $employees = Employee::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->orderBy('employee_no')
            ->get();

        $this->assertCount(6, $employees);
        $this->assertSame([
            'EMP-1001', 'EMP-1002', 'EMP-1003', 'EMP-1004', 'EMP-1005', 'EMP-1006',
        ], $employees->pluck('employee_no')->all());

        foreach ($employees as $employee) {
            $plain = $employee->full_national_id;
            $this->assertNotNull($plain);
            $this->assertTrue(NationalId::isValid($plain));
            $raw = DB::table('employees')->where('id', $employee->id)->first();
            $this->assertNotNull($raw);
            $this->assertNotSame($plain, $raw->national_id_encrypted);
            $this->assertSame($plain, Crypt::decryptString((string) $raw->national_id_encrypted));
            $this->assertSame(Employee::hashNationalId($plain), $raw->national_id_hash);
            $this->assertSame(substr($plain, -4), $raw->national_id_last4);
        }

        $terminated = $employees->firstWhere('employee_no', 'EMP-1006');
        $this->assertNotNull($terminated);
        $this->assertSame('terminated', $terminated->status);

        $this->seed(EmployeeDemoSeeder::class);
        $this->assertCount(
            6,
            Employee::withoutGlobalScopes()->where('company_id', $company->id)->get(),
        );
    }

    public function test_pii_is_absent_from_logs_and_audit_payloads_across_people_flows(): void
    {
        Event::fake([MessageLogged::class]);

        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $employeeNationalId = '1234567891';
        $dependentNationalId = '0012345679';
        $oldBank = '0123456789001';
        $oldSheba = 'IR820540102680020817909002';
        $newBank = '5555444433332222';
        $newSheba = 'IR220000000000000000000001';
        $documentMarker = 'SECRET-DOC-MARKER-9f3a';
        $pdfWithMarker = "%PDF-1.4\n% {$documentMarker}\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF\n";

        $this->actingAs($owner)->post('/employees', $this->employeePayload([
            'employee_no' => 'EMP-PII',
            'national_id' => $employeeNationalId,
            'bank_name' => 'بانک اول',
            'bank_account' => $oldBank,
            'sheba' => $oldSheba,
        ]))->assertSessionDoesntHaveErrors();

        $employee = Employee::withoutGlobalScopes()->where('employee_no', 'EMP-PII')->firstOrFail();

        $this->actingAs($owner)->put("/employees/{$employee->id}", [
            'employee_no' => 'EMP-PII',
            'first_name' => 'تازه',
            'last_name' => $employee->last_name,
            'national_id' => '',
            'hire_date' => $employee->hire_date->format('Y-m-d'),
            'status' => 'suspended',
            'bank_name' => 'بانک دوم',
            'bank_account' => $newBank,
            'sheba' => $newSheba,
        ])->assertSessionDoesntHaveErrors();

        $this->actingAs($owner)->post("/employees/{$employee->id}/dependents", $this->dependentPayload([
            'name' => 'وابستهٔ محرمانه',
            'national_id' => $dependentNationalId,
        ]))->assertSessionDoesntHaveErrors();

        $this->actingAs($owner)->post("/employees/{$employee->id}/documents", [
            'type' => 'id_card',
            'title' => 'مدرک محرمانه',
            'file' => UploadedFile::fake()->createWithContent('secret.pdf', $pdfWithMarker),
        ])->assertSessionDoesntHaveErrors();

        $document = Document::withoutGlobalScopes()->where('employee_id', $employee->id)->firstOrFail();
        $this->actingAs($owner)
            ->get("/employees/{$employee->id}/documents/{$document->id}/download")
            ->assertOk();

        $auditRows = DB::table('audit_logs')->get();
        $actions = $auditRows->pluck('action')->all();
        foreach ([
            'employee.created', 'employee.updated', 'employee.status_changed',
            'dependent.created', 'document.uploaded', 'document.downloaded',
        ] as $expectedAction) {
            $this->assertContains($expectedAction, $actions);
        }

        $needles = [
            $employeeNationalId,
            $dependentNationalId,
            $oldBank,
            $oldSheba,
            $newBank,
            $newSheba,
            $document->path,
            $documentMarker,
        ];

        foreach ($auditRows as $row) {
            $serialized = json_encode((array) $row, JSON_UNESCAPED_UNICODE);
            $this->assertIsString($serialized);
            foreach ($needles as $needle) {
                $this->assertStringNotContainsString($needle, $serialized);
            }
        }

        foreach (Event::dispatched(MessageLogged::class) as $arguments) {
            $event = $arguments[0] ?? null;
            if (! $event instanceof MessageLogged) {
                continue;
            }
            $serialized = $event->message.' '.json_encode($event->context, JSON_UNESCAPED_UNICODE);
            foreach ($needles as $needle) {
                $this->assertStringNotContainsString($needle, $serialized);
            }
        }

        foreach ([app_path('Services/People'), app_path('Http/Controllers/People')] as $directory) {
            foreach (File::allFiles($directory) as $file) {
                $source = (string) file_get_contents($file->getPathname());
                $this->assertDoesNotMatchRegularExpression(
                    '/\bLog::|\blogger\s*\(/',
                    $source,
                    $file->getRelativePathname(),
                );
            }
        }
    }

    public function test_migration_backfills_dependent_hash_and_document_encryption_and_unique_indexes(): void
    {
        $migration = require database_path('migrations/2026_12_20_030100_harden_dependents_and_documents.php');

        $this->assertTrue(Schema::hasIndex('dependents', 'dependents_company_id_national_id_hash_unique', 'unique'));
        $this->assertTrue(Schema::hasIndex('employees', 'employees_company_id_bank_account_hash_unique', 'unique'));
        $this->assertTrue(Schema::hasIndex('employees', 'employees_company_id_sheba_hash_unique', 'unique'));

        $migration->down();
        $this->assertFalse(Schema::hasIndex('dependents', 'dependents_company_id_national_id_hash_unique', 'unique'));
        $this->assertTrue(Schema::hasIndex('dependents', 'dependents_company_id_national_id_hash_index'));
        $this->assertFalse(Schema::hasIndex('employees', 'employees_company_id_bank_account_hash_unique', 'unique'));
        $this->assertFalse(Schema::hasIndex('employees', 'employees_company_id_sheba_hash_unique', 'unique'));
        $this->assertTrue(Schema::hasIndex('employees', 'employees_company_id_bank_account_hash_index'));
        $this->assertTrue(Schema::hasIndex('employees', 'employees_company_id_sheba_hash_index'));

        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company, ['employee_no' => 'EMP-MIGRATION']);
        $plainNationalId = '0012345679';
        $legacyHash = Employee::hashNationalId($plainNationalId);
        $dependentIds = [];

        foreach ([1, 2] as $index) {
            $dependentIds[] = DB::table('dependents')->insertGetId([
                'company_id' => $company->id,
                'employee_id' => $employee->id,
                'name' => "وابستهٔ قدیمی {$index}",
                'relation' => 'child',
                'national_id_encrypted' => Crypt::encryptString($plainNationalId),
                'national_id_hash' => $legacyHash,
                'national_id_last4' => substr($plainNationalId, -4),
                'birth_date' => '2016-05-10',
                'is_insured' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $legacyPath = "employee-documents/{$company->id}/legacy.pdf";
        Storage::disk('local')->put($legacyPath, self::PDF_BYTES);
        $legacyDocument = Document::create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'uploaded_by' => null,
            'type' => 'id_card',
            'title' => 'مدرک قدیمی',
            'original_name' => 'legacy.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen(self::PDF_BYTES),
            'path' => $legacyPath,
            'file_hash' => hash('sha256', self::PDF_BYTES),
        ]);

        $alreadyPath = "employee-documents/{$company->id}/already-encrypted.pdf";
        $alreadyPlain = 'already-encrypted-content';
        $alreadyCiphertext = Crypt::encryptString($alreadyPlain);
        Storage::disk('local')->put($alreadyPath, $alreadyCiphertext);
        $alreadyDocument = Document::create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'uploaded_by' => null,
            'type' => 'other',
            'title' => 'مدرک رمزنگاری‌شده',
            'original_name' => 'already-encrypted.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => strlen($alreadyPlain),
            'path' => $alreadyPath,
            'file_hash' => hash('sha256', $alreadyPlain),
        ]);

        try {
            $migration->up();
            $this->fail('Duplicate dependent national IDs must abort migration.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Duplicate dependent national IDs exist; resolve manually before migrating.',
                $exception->getMessage(),
            );
        }

        $this->assertTrue(Schema::hasIndex('dependents', 'dependents_company_id_national_id_hash_index'));
        $this->assertFalse(Schema::hasIndex('dependents', 'dependents_company_id_national_id_hash_unique', 'unique'));
        $this->assertSame(
            Dependent::hashNationalId($plainNationalId),
            DB::table('dependents')->where('id', $dependentIds[0])->value('national_id_hash'),
        );
        $this->assertSame(self::PDF_BYTES, Storage::disk('local')->get($legacyPath));

        DB::table('dependents')->where('id', $dependentIds[1])->delete();

        $migration->up();

        $remainingDependent = DB::table('dependents')->where('id', $dependentIds[0])->first();
        $this->assertNotNull($remainingDependent);
        $this->assertSame(Dependent::hashNationalId($plainNationalId), $remainingDependent->national_id_hash);
        $this->assertNotSame($legacyHash, $remainingDependent->national_id_hash);
        $this->assertSame($plainNationalId, Crypt::decryptString((string) $remainingDependent->national_id_encrypted));

        $legacyStored = Storage::disk('local')->get($legacyPath);
        $this->assertIsString($legacyStored);
        $this->assertNotSame(self::PDF_BYTES, $legacyStored);
        $this->assertSame(self::PDF_BYTES, Crypt::decryptString($legacyStored));
        $this->assertSame($alreadyCiphertext, Storage::disk('local')->get($alreadyPath));
        $this->assertSame($alreadyPlain, Crypt::decryptString((string) Storage::disk('local')->get($alreadyPath)));
        $this->assertSame([], Storage::disk('public')->allFiles());

        $this->assertTrue(Schema::hasIndex('dependents', 'dependents_company_id_national_id_hash_unique', 'unique'));
        $this->assertFalse(Schema::hasIndex('dependents', 'dependents_company_id_national_id_hash_index'));
        $this->assertTrue(Schema::hasIndex('employees', 'employees_company_id_bank_account_hash_unique', 'unique'));
        $this->assertTrue(Schema::hasIndex('employees', 'employees_company_id_sheba_hash_unique', 'unique'));
        $this->assertFalse(Schema::hasIndex('employees', 'employees_company_id_bank_account_hash_index'));
        $this->assertFalse(Schema::hasIndex('employees', 'employees_company_id_sheba_hash_index'));

        $migration->down();

        $this->assertFalse(Schema::hasIndex('dependents', 'dependents_company_id_national_id_hash_unique', 'unique'));
        $this->assertTrue(Schema::hasIndex('dependents', 'dependents_company_id_national_id_hash_index'));
        $this->assertFalse(Schema::hasIndex('employees', 'employees_company_id_bank_account_hash_unique', 'unique'));
        $this->assertFalse(Schema::hasIndex('employees', 'employees_company_id_sheba_hash_unique', 'unique'));
        $this->assertTrue(Schema::hasIndex('employees', 'employees_company_id_bank_account_hash_index'));
        $this->assertTrue(Schema::hasIndex('employees', 'employees_company_id_sheba_hash_index'));
        $this->assertSame(
            Employee::hashNationalId($plainNationalId),
            DB::table('dependents')->where('id', $dependentIds[0])->value('national_id_hash'),
        );
        $this->assertSame(self::PDF_BYTES, Storage::disk('local')->get($legacyPath));
        $this->assertSame($alreadyPlain, Storage::disk('local')->get($alreadyPath));

        $migration->up();

        $this->assertTrue(Schema::hasIndex('dependents', 'dependents_company_id_national_id_hash_unique', 'unique'));
        $this->assertTrue(Schema::hasIndex('employees', 'employees_company_id_bank_account_hash_unique', 'unique'));
        $this->assertTrue(Schema::hasIndex('employees', 'employees_company_id_sheba_hash_unique', 'unique'));
        $this->assertSame(
            Dependent::hashNationalId($plainNationalId),
            DB::table('dependents')->where('id', $dependentIds[0])->value('national_id_hash'),
        );
        $encryptedLegacyAgain = Storage::disk('local')->get($legacyPath);
        $this->assertIsString($encryptedLegacyAgain);
        $this->assertNotSame(self::PDF_BYTES, $encryptedLegacyAgain);
        $this->assertSame(self::PDF_BYTES, Crypt::decryptString($encryptedLegacyAgain));
        $this->assertSame($alreadyPlain, Crypt::decryptString((string) Storage::disk('local')->get($alreadyPath)));
        $this->assertNotNull($legacyDocument->id);
        $this->assertNotNull($alreadyDocument->id);
    }
}
