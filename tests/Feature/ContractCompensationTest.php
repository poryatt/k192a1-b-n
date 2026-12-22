<?php

namespace Tests\Feature;

use App\Models\AllowanceType;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Contract;
use App\Models\ContractAllowance;
use App\Models\Employee;
use App\Models\SalaryChange;
use App\Models\User;
use App\Services\People\AllowanceTypeService;
use App\Services\People\CompensationResolver;
use App\Services\People\ContractService;
use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;
use Database\Seeders\Demo\ContractDemoSeeder;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use Mockery;
use Tests\Concerns\InteractsWithTenancy;
use Tests\TestCase;

class ContractCompensationTest extends TestCase
{
    use InteractsWithTenancy, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedRoles();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function contractPayload(array $overrides = []): array
    {
        return array_merge([
            'contract_no' => fake()->unique()->numerify('CT-######'),
            'type' => 'permanent',
            'start_date' => '2024-01-01',
            'end_date' => null,
            'base_salary_rial' => 100_000_000,
            'status' => 'active',
            'signed_at' => '2024-01-01',
        ], $overrides);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeContract(Company $company, Employee $employee, array $overrides = []): Contract
    {
        return Contract::factory()->create(array_merge([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'start_date' => '2024-01-01',
            'end_date' => null,
            'base_salary_rial' => 100_000_000,
            'status' => 'active',
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeAllowanceType(Company $company, array $overrides = []): AllowanceType
    {
        return AllowanceType::factory()->create(array_merge([
            'company_id' => $company->id,
            'calc_type' => 'fixed',
            'effective_from' => '2024-01-01',
            'effective_to' => null,
            'taxable' => false,
            'insurable' => false,
            'source_note' => 'دادهٔ ساختگی نمونه',
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function makeAllowance(Contract $contract, AllowanceType $type, array $overrides = []): ContractAllowance
    {
        return ContractAllowance::factory()->create(array_merge([
            'company_id' => $contract->company_id,
            'contract_id' => $contract->id,
            'allowance_type_id' => $type->id,
            'amount_rial' => $type->calc_type === 'fixed' ? 5_000_000 : null,
            'percent' => $type->calc_type === 'percent' ? '5.00' : null,
            'effective_from' => '2024-01-01',
            'effective_to' => null,
            'source' => 'دادهٔ ساختگی نمونه — بند نمونه',
        ], $overrides));
    }

    /**
     * @param  array<string, string>  $expected  field => exact message
     */
    private function assertValidationFailure(callable $callback, array $expected): void
    {
        try {
            $callback();
            $this->fail('Expected a ValidationException was not thrown.');
        } catch (ValidationException $exception) {
            $errors = $exception->errors();

            foreach ($expected as $field => $message) {
                $this->assertArrayHasKey($field, $errors, "Missing validation error for [{$field}].");
                $this->assertContains($message, $errors[$field], "Wrong message for [{$field}].");
            }
        }
    }

    private function assertLogicFailure(callable $callback): void
    {
        try {
            $callback();
            $this->fail('Expected a LogicException was not thrown.');
        } catch (LogicException $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }
    }

    private function faDigits(string $value): string
    {
        return strtr($value, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);
    }

    public function test_owner_can_update_contract_over_http_and_audit_before_after(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $otherEmployee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee, [
            'contract_no' => 'CT-OLD',
            'start_date' => '2024-01-01',
            'end_date' => '2024-12-31',
            'base_salary_rial' => 100_000_000,
        ]);

        $this->actingAs($owner)
            ->put("/contracts/{$contract->id}", [
                'contract_no' => 'CT-NEW',
                'type' => 'fixed_term',
                'start_date' => '2024-02-01',
                'end_date' => '2024-12-31',
                'base_salary_rial' => 999_000_000,
                'employee_id' => $otherEmployee->id,
                'status' => 'active',
                'signed_at' => '2024-02-01',
            ])
            ->assertRedirect("/contracts/{$contract->id}")
            ->assertSessionHasNoErrors();

        $contract->refresh();
        $this->assertSame('CT-NEW', $contract->contract_no);
        $this->assertSame('fixed_term', $contract->type);
        $this->assertSame($employee->id, $contract->employee_id);
        $this->assertSame(100_000_000, $contract->base_salary_rial);

        $audit = AuditLog::withoutGlobalScopes()
            ->where('action', 'contract.updated')
            ->where('entity_id', $contract->id)
            ->latest('id')
            ->firstOrFail();

        $expectedKeys = [
            'contract_no', 'employee_id', 'type', 'start_date', 'end_date',
            'base_salary_rial', 'status', 'signed_at',
        ];

        $this->assertSame($expectedKeys, array_keys($audit->before_json));
        $this->assertSame($expectedKeys, array_keys($audit->after_json));
        $this->assertSame('CT-OLD', $audit->before_json['contract_no']);
        $this->assertSame('2024-01-01', $audit->before_json['start_date']);
        $this->assertSame('2024-12-31', $audit->before_json['end_date']);
        $this->assertSame('CT-NEW', $audit->after_json['contract_no']);
        $this->assertSame('fixed_term', $audit->after_json['type']);
        $this->assertSame('2024-02-01', $audit->after_json['start_date']);
        $this->assertSame(100_000_000, $audit->after_json['base_salary_rial']);
    }

    public function test_contract_service_rejects_reversed_date_range_on_create_and_update(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $service = app(ContractService::class);
        $existing = $this->makeContract($company, $employee, [
            'contract_no' => 'CT-BASE',
            'start_date' => '2024-01-01',
            'end_date' => '2024-12-31',
        ]);
        $message = 'تاریخ پایان قرارداد نمی‌تواند قبل از تاریخ شروع باشد.';

        $this->assertValidationFailure(
            fn () => $service->create($employee, $this->contractPayload([
                'contract_no' => 'CT-REVERSED',
                'start_date' => '2024-06-01',
                'end_date' => '2024-05-31',
            ])),
            ['end_date' => $message],
        );

        $this->assertSame(1, Contract::withoutGlobalScopes()->where('employee_id', $employee->id)->count());
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'contract.created',
            'company_id' => $company->id,
        ]);

        $this->assertValidationFailure(
            fn () => $service->update($existing, $this->contractPayload([
                'contract_no' => $existing->contract_no,
                'start_date' => '2024-06-01',
                'end_date' => '2024-05-31',
            ])),
            ['end_date' => $message],
        );

        $existing->refresh();
        $this->assertSame('2024-01-01', $existing->start_date->toDateString());
        $this->assertSame('2024-12-31', $existing->end_date->toDateString());
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'contract.updated',
            'entity_id' => $existing->id,
        ]);
    }

    public function test_contract_service_update_ignores_tenant_keys_and_base_salary(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $employeeA = $this->makeEmployee($companyA);
        $employeeB = $this->makeEmployee($companyB);
        $service = app(ContractService::class);

        $contract = $service->create($employeeA, $this->contractPayload([
            'contract_no' => 'CT-TENANT-A',
            'start_date' => '2024-01-01',
            'end_date' => '2024-12-31',
            'base_salary_rial' => 100_000_000,
            'company_id' => $companyB->id,
            'employee_id' => $employeeB->id,
        ]));

        $this->assertSame($companyA->id, $contract->company_id);
        $this->assertSame($employeeA->id, $contract->employee_id);
        $this->assertSame(100_000_000, $contract->base_salary_rial);

        $updated = $service->update($contract, $this->contractPayload([
            'contract_no' => 'CT-TENANT-A',
            'type' => 'fixed_term',
            'start_date' => '2024-02-01',
            'end_date' => '2024-12-31',
            'base_salary_rial' => 999_000_000,
            'company_id' => $companyB->id,
            'employee_id' => $employeeB->id,
        ]));

        $this->assertSame($companyA->id, $updated->company_id);
        $this->assertSame($employeeA->id, $updated->employee_id);
        $this->assertSame(100_000_000, $updated->base_salary_rial);
        $this->assertSame('fixed_term', $updated->type);
        $this->assertSame('2024-02-01', $updated->start_date->toDateString());

        $direct = Contract::withoutGlobalScopes()->findOrFail($contract->id);
        $direct->company_id = $companyB->id;
        $this->assertLogicFailure(fn () => $direct->save());

        $direct = Contract::withoutGlobalScopes()->findOrFail($contract->id);
        $direct->employee_id = $employeeB->id;
        $this->assertLogicFailure(fn () => $direct->save());

        $direct = Contract::withoutGlobalScopes()->findOrFail($contract->id);
        $this->assertSame($companyA->id, $direct->company_id);
        $this->assertSame($employeeA->id, $direct->employee_id);
    }

    public function test_overlapping_non_cancelled_contracts_are_blocked_while_adjacent_and_cancelled_are_allowed(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $otherEmployee = $this->makeEmployee($company);
        $service = app(ContractService::class);

        $this->makeContract($company, $employee, [
            'contract_no' => 'CT-BASE',
            'start_date' => '2024-01-01',
            'end_date' => '2024-12-31',
            'status' => 'active',
        ]);

        $this->assertValidationFailure(
            fn () => $service->create($employee, $this->contractPayload([
                'contract_no' => 'CT-OVERLAP',
                'start_date' => '2024-06-01',
                'end_date' => '2025-06-01',
            ])),
            ['start_date' => 'این بازه با قرارداد «CT-BASE» هم‌پوشانی دارد. برای هر کارمند در یک زمان فقط یک قرارداد فعال مجاز است.'],
        );

        $adjacent = $service->create($employee, $this->contractPayload([
            'contract_no' => 'CT-ADJACENT',
            'start_date' => '2025-01-01',
            'end_date' => null,
        ]));
        $this->assertTrue($adjacent->exists);

        $this->makeContract($company, $employee, [
            'contract_no' => 'CT-CANCELLED',
            'start_date' => '2023-01-01',
            'end_date' => '2023-12-31',
            'status' => 'cancelled',
        ]);

        $before = $service->create($employee, $this->contractPayload([
            'contract_no' => 'CT-2023',
            'start_date' => '2023-01-01',
            'end_date' => '2023-12-31',
        ]));
        $this->assertTrue($before->exists);

        $other = $service->create($otherEmployee, $this->contractPayload([
            'contract_no' => 'CT-OTHER-EMPLOYEE',
            'start_date' => '2024-06-01',
            'end_date' => '2024-12-31',
        ]));
        $this->assertTrue($other->exists);

        $this->assertValidationFailure(
            fn () => $service->update($adjacent, $this->contractPayload([
                'contract_no' => 'CT-ADJACENT',
                'start_date' => '2024-12-31',
                'end_date' => null,
            ])),
            ['start_date' => 'این بازه با قرارداد «CT-BASE» هم‌پوشانی دارد. برای هر کارمند در یک زمان فقط یک قرارداد فعال مجاز است.'],
        );

        $this->assertSame('2025-01-01', $adjacent->refresh()->start_date->toDateString());
    }

    public function test_allowance_writes_require_allowances_manage_and_hr_is_allowed_while_accountant_is_forbidden(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $hr = $this->makeUser($company, 'hr');
        $accountant = $this->makeUser($company, 'accountant');
        $contract = $this->makeContract($company, $employee);
        $type = $this->makeAllowanceType($company);
        $payload = [
            'allowance_type_id' => $type->id,
            'amount_rial' => 5_000_000,
            'effective_from' => '2024-06-01',
            'effective_to' => '2024-07-31',
            'source' => 'بند نمونه',
        ];

        $this->actingAs($accountant)
            ->post("/contracts/{$contract->id}/allowances", $payload)
            ->assertForbidden();

        $this->assertSame(0, ContractAllowance::withoutGlobalScopes()->count());

        $onlyContractManager = User::factory()->create([
            'company_id' => $company->id,
            'status' => 'active',
        ]);
        $onlyContractManager->givePermissionTo(['contracts.view', 'contracts.manage']);

        $this->actingAs($onlyContractManager)
            ->post("/contracts/{$contract->id}/allowances", $payload)
            ->assertForbidden();

        $this->assertSame(0, ContractAllowance::withoutGlobalScopes()->count());

        $this->actingAs($hr)
            ->post("/contracts/{$contract->id}/allowances", $payload)
            ->assertRedirect("/contracts/{$contract->id}")
            ->assertSessionHasNoErrors();

        $allowance = ContractAllowance::withoutGlobalScopes()->firstOrFail();
        $this->assertSame(5_000_000, $allowance->amount_rial);

        $this->actingAs($accountant)
            ->put("/contracts/{$contract->id}/allowances/{$allowance->id}", array_merge($payload, [
                'amount_rial' => 7_000_000,
            ]))
            ->assertForbidden();
        $this->assertSame(5_000_000, $allowance->refresh()->amount_rial);

        $this->actingAs($hr)
            ->put("/contracts/{$contract->id}/allowances/{$allowance->id}", array_merge($payload, [
                'amount_rial' => 7_000_000,
                'source' => 'بند اصلاح‌شده',
            ]))
            ->assertRedirect("/contracts/{$contract->id}")
            ->assertSessionHasNoErrors();

        $this->assertSame(7_000_000, $allowance->refresh()->amount_rial);
        $this->assertSame('بند اصلاح‌شده', $allowance->source);

        $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/allowances", array_merge($payload, [
                'effective_from' => '2024-08-01',
                'effective_to' => null,
                'source' => 'بند مالک',
            ]))
            ->assertRedirect("/contracts/{$contract->id}")
            ->assertSessionHasNoErrors();
        $this->assertSame(2, ContractAllowance::withoutGlobalScopes()->where('contract_id', $contract->id)->count());
    }

    public function test_allowance_service_rejects_mode_mismatch_missing_source_and_reversed_dates(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $contract = $this->makeContract($company, $employee);
        $fixed = $this->makeAllowanceType($company, ['code' => 'SYN-FIXED']);
        $percent = $this->makeAllowanceType($company, ['code' => 'SYN-PERCENT', 'calc_type' => 'percent']);
        $service = app(ContractService::class);
        $base = [
            'allowance_type_id' => $fixed->id,
            'amount_rial' => 5_000_000,
            'percent' => null,
            'effective_from' => '2024-06-01',
            'effective_to' => null,
            'source' => 'قرارداد نمونه، بند ۲',
        ];

        $this->assertValidationFailure(
            fn () => $service->addAllowance($contract, array_merge($base, [
                'amount_rial' => null,
                'percent' => 5,
            ])),
            [
                'percent' => 'برای مزایای مبلغی، درصد قابل قبول نیست.',
                'amount_rial' => 'برای مزایای مبلغی، مبلغ به ریال الزامی است.',
            ],
        );

        $this->assertValidationFailure(
            fn () => $service->addAllowance($contract, array_merge($base, ['amount_rial' => null])),
            ['amount_rial' => 'برای مزایای مبلغی، مبلغ به ریال الزامی است.'],
        );

        $this->assertValidationFailure(
            fn () => $service->addAllowance($contract, array_merge($base, ['amount_rial' => -1])),
            ['amount_rial' => 'مبلغ مزایا نمی‌تواند منفی باشد.'],
        );

        $this->assertValidationFailure(
            fn () => $service->addAllowance($contract, array_merge($base, ['amount_rial' => '10.5'])),
            ['amount_rial' => 'مبلغ مزایا باید عدد صحیح و به ریال باشد.'],
        );

        $this->assertValidationFailure(
            fn () => $service->addAllowance($contract, [
                'allowance_type_id' => $percent->id,
                'amount_rial' => 5_000_000,
                'percent' => null,
                'effective_from' => '2024-06-01',
                'effective_to' => null,
                'source' => 'قرارداد نمونه، بند ۳',
            ]),
            [
                'amount_rial' => 'برای مزایای درصدی، مبلغ ریالی قابل قبول نیست.',
                'percent' => 'برای مزایای درصدی، درصد الزامی است.',
            ],
        );

        $this->assertValidationFailure(
            fn () => $service->addAllowance($contract, array_merge($base, ['source' => '   '])),
            ['source' => 'منبع یا مستند مقدار مزایا الزامی است.'],
        );

        $this->assertValidationFailure(
            fn () => $service->addAllowance($contract, array_merge($base, ['source' => str_repeat('a', 201)])),
            ['source' => 'منبع یا مستند مقدار مزایا الزامی است.'],
        );

        $this->assertValidationFailure(
            fn () => $service->addAllowance($contract, array_merge($base, [
                'effective_from' => '2024-06-01',
                'effective_to' => '2024-05-31',
            ])),
            ['effective_to' => 'تاریخ پایان مزایا نمی‌تواند قبل از تاریخ اثر باشد.'],
        );

        $this->assertSame(0, ContractAllowance::withoutGlobalScopes()->count());
        $this->assertDatabaseMissing('audit_logs', [
            'action' => 'contract_allowance.created',
            'company_id' => $company->id,
        ]);
    }

    public function test_allowance_percent_rejects_more_than_two_decimals_and_accepts_zero_and_hundred_boundaries(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee);
        $percent = $this->makeAllowanceType($company, ['code' => 'SYN-PCT', 'calc_type' => 'percent']);
        $service = app(ContractService::class);

        $this->assertValidationFailure(
            fn () => $service->addAllowance($contract, [
                'allowance_type_id' => $percent->id,
                'percent' => '12.345',
                'effective_from' => '2024-01-01',
                'effective_to' => '2024-01-31',
                'source' => 'بند اعشار نامعتبر',
            ]),
            ['percent' => 'درصد مزایا حداکثر دو رقم اعشار می‌تواند داشته باشد.'],
        );
        $this->assertSame(0, ContractAllowance::withoutGlobalScopes()->count());

        $zero = $service->addAllowance($contract, [
            'allowance_type_id' => $percent->id,
            'percent' => 0,
            'effective_from' => '2024-01-01',
            'effective_to' => '2024-01-31',
            'source' => 'بند صفر',
        ]);
        $hundred = $service->addAllowance($contract, [
            'allowance_type_id' => $percent->id,
            'percent' => 100,
            'effective_from' => '2024-02-01',
            'effective_to' => '2024-02-29',
            'source' => 'بند صد',
        ]);
        $decimal = $service->addAllowance($contract, [
            'allowance_type_id' => $percent->id,
            'percent' => '12.34',
            'effective_from' => '2024-03-01',
            'effective_to' => null,
            'source' => 'بند اعشار معتبر',
        ]);

        $this->assertSame(0.0, (float) $zero->percent);
        $this->assertSame('0٪', $zero->valueLabel());
        $this->assertSame(100.0, (float) $hundred->percent);
        $this->assertSame('100٪', $hundred->valueLabel());
        $this->assertSame('12.34', (string) $decimal->percent);
        $this->assertSame('12.34٪', $decimal->valueLabel());
        $this->assertNull($zero->amount_rial);
        $this->assertNull($hundred->amount_rial);
        $this->assertNull($decimal->amount_rial);

        $this->assertValidationFailure(
            fn () => $service->addAllowance($contract, [
                'allowance_type_id' => $percent->id,
                'percent' => '100.01',
                'effective_from' => '2024-04-01',
                'effective_to' => null,
                'source' => 'بند بالای صد',
            ]),
            ['percent' => 'درصد مزایا باید بین ۰ تا ۱۰۰ باشد.'],
        );

        $this->assertValidationFailure(
            fn () => $service->addAllowance($contract, [
                'allowance_type_id' => $percent->id,
                'percent' => '-0.01',
                'effective_from' => '2024-04-01',
                'effective_to' => null,
                'source' => 'بند منفی',
            ]),
            ['percent' => 'درصد مزایا باید بین ۰ تا ۱۰۰ باشد.'],
        );

        $response = $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/allowances", [
                'allowance_type_id' => $percent->id,
                'percent' => '12.345',
                'effective_from' => '2024-04-01',
                'source' => 'بند فرم',
            ]);
        $response->assertSessionHasErrors('percent');
        $this->assertSame(
            'درصد مزایا حداکثر دو رقم اعشار می‌تواند داشته باشد.',
            session('errors')->first('percent'),
        );
    }

    public function test_allowance_overlap_across_same_code_versions_is_blocked_on_one_contract(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $contract = $this->makeContract($company, $employee);
        $versionOne = $this->makeAllowanceType($company, [
            'code' => 'SYN-MULTI',
            'effective_from' => '2024-01-01',
            'effective_to' => '2024-12-31',
        ]);
        $versionTwo = $this->makeAllowanceType($company, [
            'code' => 'SYN-MULTI',
            'effective_from' => '2024-06-01',
            'effective_to' => '2025-12-31',
        ]);
        $service = app(ContractService::class);

        $first = $service->addAllowance($contract, [
            'allowance_type_id' => $versionOne->id,
            'amount_rial' => 5_000_000,
            'effective_from' => '2024-07-01',
            'effective_to' => '2024-08-31',
            'source' => 'بند نسخهٔ اول',
        ]);
        $this->assertTrue($first->exists);

        $this->assertValidationFailure(
            fn () => $service->addAllowance($contract, [
                'allowance_type_id' => $versionTwo->id,
                'amount_rial' => 6_000_000,
                'effective_from' => '2024-08-01',
                'effective_to' => '2024-08-31',
                'source' => 'بند نسخهٔ دوم',
            ]),
            ['effective_from' => 'این بازه با مقدار دیگری از همین نوع مزایا در این قرارداد هم‌پوشانی دارد.'],
        );

        $this->assertSame(1, ContractAllowance::withoutGlobalScopes()->where('contract_id', $contract->id)->count());

        $adjacent = $service->addAllowance($contract, [
            'allowance_type_id' => $versionTwo->id,
            'amount_rial' => 6_000_000,
            'effective_from' => '2024-09-01',
            'effective_to' => '2024-09-30',
            'source' => 'بند مجاور نسخهٔ دوم',
        ]);

        $this->assertTrue($adjacent->exists);
        $this->assertSame(2, ContractAllowance::withoutGlobalScopes()->where('contract_id', $contract->id)->count());
    }

    public function test_allowance_type_same_code_overlapping_windows_are_rejected_and_adjacent_windows_allowed(): void
    {
        $company = $this->makeCompany();
        $otherCompany = $this->makeCompany();
        $service = app(AllowanceTypeService::class);
        $payload = [
            'code' => 'SYN-ADJACENT-TYPE',
            'name' => 'کمک‌هزینهٔ نمونه',
            'calc_type' => 'fixed',
            'taxable' => false,
            'insurable' => false,
            'effective_from' => '2024-01-01',
            'effective_to' => '2024-12-31',
            'source_note' => null,
            'company_id' => $otherCompany->id,
            'unknown_field' => 'ignored',
        ];

        $first = $service->create($company->id, $payload);
        $this->assertSame($company->id, $first->company_id);
        $this->assertSame('SYN-ADJACENT-TYPE', $first->code);
        $this->assertNull($first->source_note);

        $this->assertValidationFailure(
            fn () => $service->create($company->id, array_merge($payload, [
                'effective_from' => '2024-01-01',
                'effective_to' => '2024-06-30',
            ])),
            ['code' => 'این کد در همین تاریخ اعتبار قبلاً ثبت شده است.'],
        );

        $this->assertValidationFailure(
            fn () => $service->create($company->id, array_merge($payload, [
                'effective_from' => '2024-06-01',
                'effective_to' => '2025-01-01',
            ])),
            ['effective_from' => 'بازهٔ اعتبار این کد با نسخهٔ دیگری از همین کد هم‌پوشانی دارد.'],
        );

        $adjacent = $service->create($company->id, array_merge($payload, [
            'effective_from' => '2025-01-01',
            'effective_to' => null,
        ]));
        $this->assertTrue($adjacent->exists);
        $this->assertSame(2, AllowanceType::withoutGlobalScopes()->where('company_id', $company->id)->where('code', 'SYN-ADJACENT-TYPE')->count());
        $this->assertSame(
            2,
            AuditLog::withoutGlobalScopes()->where('action', 'allowance_type.created')->where('company_id', $company->id)->count(),
        );

        $audit = AuditLog::withoutGlobalScopes()
            ->where('action', 'allowance_type.created')
            ->where('entity_id', $first->id)
            ->firstOrFail();
        $this->assertSame([
            'code', 'name', 'calc_type', 'taxable', 'insurable',
            'effective_from', 'effective_to', 'source_note',
        ], array_keys($audit->after_json));
        $this->assertSame('2024-01-01', $audit->after_json['effective_from']);
        $this->assertSame('2024-12-31', $audit->after_json['effective_to']);
        $this->assertFalse($audit->after_json['taxable']);
        $this->assertNull($audit->after_json['source_note']);
    }

    public function test_allowance_type_taxable_requires_source_note_for_fixed_and_percent(): void
    {
        $company = $this->makeCompany();
        $service = app(AllowanceTypeService::class);
        $message = 'برای نوع مزایای مشمول مالیات، منبع یا یادداشت مستند را ثبت کنید.';
        $base = [
            'name' => 'نوع نمونه',
            'taxable' => true,
            'insurable' => false,
            'effective_from' => '2024-01-01',
            'effective_to' => null,
        ];

        $this->assertValidationFailure(
            fn () => $service->create($company->id, array_merge($base, [
                'code' => 'SYN-TAX-FIXED',
                'calc_type' => 'fixed',
                'source_note' => null,
            ])),
            ['source_note' => $message],
        );

        $this->assertValidationFailure(
            fn () => $service->create($company->id, array_merge($base, [
                'code' => 'SYN-TAX-FIXED',
                'calc_type' => 'fixed',
                'source_note' => '   ',
            ])),
            ['source_note' => $message],
        );

        $this->assertValidationFailure(
            fn () => $service->create($company->id, array_merge($base, [
                'code' => 'SYN-TAX-PERCENT',
                'name' => 'نوع درصدی نمونه',
                'calc_type' => 'percent',
                'source_note' => '',
            ])),
            ['source_note' => $message],
        );

        $fixed = $service->create($company->id, array_merge($base, [
            'code' => 'SYN-TAX-FIXED',
            'calc_type' => 'fixed',
            'source_note' => 'دادهٔ ساختگی نمونه — یادداشت داخلی',
        ]));
        $percent = $service->create($company->id, array_merge($base, [
            'code' => 'SYN-TAX-PERCENT',
            'name' => 'نوع درصدی نمونه',
            'calc_type' => 'percent',
            'source_note' => 'دادهٔ ساختگی نمونه — یادداشت داخلی',
        ]));
        $free = $service->create($company->id, [
            'code' => 'SYN-FREE',
            'name' => 'نوع بدون مالیات نمونه',
            'calc_type' => 'fixed',
            'taxable' => false,
            'insurable' => false,
            'effective_from' => '2024-01-01',
            'effective_to' => null,
            'source_note' => null,
        ]);

        $this->assertTrue($fixed->taxable);
        $this->assertTrue($percent->taxable);
        $this->assertFalse($free->taxable);
        $this->assertSame(3, AllowanceType::withoutGlobalScopes()->where('company_id', $company->id)->count());
    }

    public function test_allowance_type_formula_is_rejected_and_partial_update_preserves_flags_and_source_note(): void
    {
        $company = $this->makeCompany();
        $otherCompany = $this->makeCompany();
        $service = app(AllowanceTypeService::class);

        $this->assertValidationFailure(
            fn () => $service->create($company->id, [
                'code' => 'SYN-FORMULA',
                'name' => 'نوع فرمولی نمونه',
                'calc_type' => 'formula',
                'taxable' => false,
                'insurable' => false,
                'effective_from' => '2024-01-01',
                'effective_to' => null,
                'source_note' => null,
            ]),
            ['calc_type' => 'نوع محاسبه باید «مبلغی» یا «درصدی» باشد؛ محاسبهٔ فرمولی در این نسخه پشتیبانی نمی‌شود.'],
        );

        $type = $service->create($company->id, [
            'code' => 'SYN-IMMUTABLE',
            'name' => 'نام اولیه',
            'calc_type' => 'fixed',
            'taxable' => true,
            'insurable' => true,
            'effective_from' => '2024-01-01',
            'effective_to' => '2024-12-31',
            'source_note' => 'دادهٔ ساختگی نمونه — منبع اولیه',
            'company_id' => $otherCompany->id,
        ]);

        $this->assertSame($company->id, $type->company_id);
        $this->assertSame('نام اولیه', $type->name);
        $createAudit = AuditLog::withoutGlobalScopes()
            ->where('action', 'allowance_type.created')
            ->where('entity_id', $type->id)
            ->firstOrFail();
        $this->assertSame('2024-01-01', $createAudit->after_json['effective_from']);
        $this->assertSame('2024-12-31', $createAudit->after_json['effective_to']);
        $this->assertSame('fixed', $createAudit->after_json['calc_type']);
        $this->assertTrue($createAudit->after_json['taxable']);
        $this->assertTrue($createAudit->after_json['insurable']);
        $this->assertSame('دادهٔ ساختگی نمونه — منبع اولیه', $createAudit->after_json['source_note']);

        $updated = $service->update($type, [
            'name' => 'نام دوم',
            'code' => 'SYN-CHANGED',
            'calc_type' => 'percent',
            'effective_from' => '2030-01-01',
            'effective_to' => null,
            'company_id' => $otherCompany->id,
        ]);

        $this->assertSame('نام دوم', $updated->name);
        $this->assertSame('SYN-IMMUTABLE', $updated->code);
        $this->assertSame('fixed', $updated->calc_type);
        $this->assertSame('2024-01-01', $updated->effective_from->toDateString());
        $this->assertSame('2024-12-31', $updated->effective_to->toDateString());
        $this->assertSame($company->id, $updated->company_id);
        $this->assertTrue($updated->taxable);
        $this->assertTrue($updated->insurable);
        $this->assertSame('دادهٔ ساختگی نمونه — منبع اولیه', $updated->source_note);

        $updateAudit = AuditLog::withoutGlobalScopes()
            ->where('action', 'allowance_type.updated')
            ->where('entity_id', $type->id)
            ->latest('id')
            ->firstOrFail();
        $this->assertSame(['name', 'taxable', 'insurable', 'source_note'], array_keys($updateAudit->before_json));
        $this->assertSame(['name', 'taxable', 'insurable', 'source_note'], array_keys($updateAudit->after_json));
        $this->assertSame('نام اولیه', $updateAudit->before_json['name']);
        $this->assertSame('نام دوم', $updateAudit->after_json['name']);
        $this->assertTrue($updateAudit->after_json['taxable']);
        $this->assertTrue($updateAudit->after_json['insurable']);
        $this->assertSame('دادهٔ ساختگی نمونه — منبع اولیه', $updateAudit->after_json['source_note']);

        $this->assertValidationFailure(
            fn () => $service->update($updated, ['source_note' => '   ']),
            ['source_note' => 'برای نوع مزایای مشمول مالیات، منبع یا یادداشت مستند را ثبت کنید.'],
        );
        $this->assertSame(1, AuditLog::withoutGlobalScopes()->where('action', 'allowance_type.updated')->count());
    }

    public function test_referenced_allowance_type_flags_are_frozen_and_edit_form_disables_them(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee);
        $type = $this->makeAllowanceType($company, [
            'code' => 'SYN-USED',
            'taxable' => true,
            'insurable' => false,
            'source_note' => 'دادهٔ ساختگی نمونه — منبع',
        ]);
        $this->makeAllowance($contract, $type);
        $service = app(AllowanceTypeService::class);
        $message = 'پس از ثبت مقدار مزایا برای این نوع، وضعیت مشمول مالیات و بیمه قابل تغییر نیست؛ برای تغییر، نوع مزایای جدید تعریف کنید.';

        $this->assertValidationFailure(
            fn () => $service->update($type, ['taxable' => false]),
            ['taxable' => $message],
        );

        $this->assertValidationFailure(
            fn () => $service->update($type, ['insurable' => true]),
            ['insurable' => $message],
        );

        $updated = $service->update($type, [
            'name' => 'نام قابل ویرایش',
            'source_note' => 'یادداشت قابل ویرایش',
        ]);
        $this->assertSame('نام قابل ویرایش', $updated->name);
        $this->assertSame('یادداشت قابل ویرایش', $updated->source_note);
        $this->assertTrue($updated->taxable);
        $this->assertFalse($updated->insurable);

        $response = $this->actingAs($owner)->get('/settings/allowance-types');
        $response->assertOk();
        $response->assertSee('این نوع در قراردادها استفاده شده است؛ مشمولیت مالیات و بیمه برای حفظ سابقه قابل تغییر نیست.');
        $html = (string) $response->getContent();
        $this->assertMatchesRegularExpression('/<input type="checkbox" id="type-taxable-'.$type->id.'"[^>]*disabled/', $html);
        $this->assertMatchesRegularExpression('/<input type="checkbox" id="type-insurable-'.$type->id.'"[^>]*disabled/', $html);
        $this->assertStringNotContainsString('<input type="hidden" name="taxable" value="0">', $html);
        $this->assertStringNotContainsString('<input type="hidden" name="insurable" value="0">', $html);
    }

    public function test_allowance_type_http_update_can_uncheck_flags_with_hidden_inputs(): void
    {
        $company = $this->makeCompany();
        $owner = $this->makeUser($company, 'owner');
        $type = $this->makeAllowanceType($company, [
            'code' => 'SYN-UNCHECK',
            'taxable' => true,
            'insurable' => true,
            'source_note' => 'دادهٔ ساختگی نمونه — منبع',
        ]);

        $response = $this->actingAs($owner)->get('/settings/allowance-types');
        $response->assertOk();
        $html = (string) $response->getContent();
        $this->assertStringContainsString('<input type="hidden" name="taxable" value="0">', $html);
        $this->assertStringContainsString('<input type="hidden" name="insurable" value="0">', $html);
        $this->assertStringNotContainsString('مشمولیت مالیات و بیمه برای حفظ سابقه قابل تغییر نیست.', $html);

        $this->actingAs($owner)
            ->put("/settings/allowance-types/{$type->id}", [
                'name' => 'نام بدون پرچم',
                'taxable' => '0',
                'insurable' => '0',
                'source_note' => '',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $type->refresh();
        $this->assertSame('نام بدون پرچم', $type->name);
        $this->assertFalse($type->taxable);
        $this->assertFalse($type->insurable);
        $this->assertNull($type->source_note);
    }

    public function test_allowance_type_immutable_fields_cannot_be_changed_directly_at_model_layer(): void
    {
        $company = $this->makeCompany();
        $otherCompany = $this->makeCompany();
        $type = $this->makeAllowanceType($company, [
            'code' => 'SYN-LOCKED',
            'calc_type' => 'fixed',
            'effective_from' => '2024-01-01',
            'effective_to' => '2024-12-31',
        ]);

        foreach ([
            ['code', 'SYN-CHANGED'],
            ['calc_type', 'percent'],
            ['effective_from', '2024-06-01'],
            ['effective_to', null],
            ['company_id', $otherCompany->id],
        ] as [$field, $value]) {
            $fresh = AllowanceType::withoutGlobalScopes()->findOrFail($type->id);
            $fresh->setAttribute($field, $value);
            $this->assertLogicFailure(fn () => $fresh->save());
        }

        $fresh = AllowanceType::withoutGlobalScopes()->findOrFail($type->id);
        $this->assertSame('SYN-LOCKED', $fresh->code);
        $this->assertSame('fixed', $fresh->calc_type);
        $this->assertSame('2024-01-01', $fresh->effective_from->toDateString());
        $this->assertSame('2024-12-31', $fresh->effective_to->toDateString());
        $this->assertSame($company->id, $fresh->company_id);

        $fresh->name = 'نام مجاز';
        $fresh->source_note = 'یادداشت مجاز';
        $fresh->save();
        $this->assertSame('نام مجاز', $fresh->fresh()->name);
        $this->assertSame('یادداشت مجاز', $fresh->fresh()->source_note);
    }

    public function test_salary_change_service_requires_authorized_same_company_approver_and_reason(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $employee = $this->makeEmployee($companyA);
        $ownerA = $this->makeUser($companyA, 'owner');
        $hrA = $this->makeUser($companyA, 'hr');
        $ownerB = $this->makeUser($companyB, 'owner');
        $contract = $this->makeContract($companyA, $employee, [
            'start_date' => '2024-01-01',
            'end_date' => null,
            'base_salary_rial' => 100_000_000,
        ]);
        $service = app(ContractService::class);
        $valid = [
            'new_base_rial' => 120_000_000,
            'effective_date' => '2025-01-01',
            'reason' => 'افزایش سالانه',
        ];
        $unauthorizedMessage = 'ثبت تغییر مزد فقط توسط تأییدکنندهٔ مجاز همان شرکت انجام می‌شود.';

        foreach ([$hrA, $ownerB] as $approver) {
            try {
                $service->recordSalaryChange($contract, $valid, $approver);
                $this->fail('Expected an AuthorizationException.');
            } catch (AuthorizationException $exception) {
                $this->assertSame($unauthorizedMessage, $exception->getMessage());
            }
        }

        $this->assertSame(0, SalaryChange::withoutGlobalScopes()->count());

        $this->assertValidationFailure(
            fn () => $service->recordSalaryChange($contract, array_merge($valid, ['reason' => '   ']), $ownerA),
            ['reason' => 'دلیل تغییر مزد الزامی است.'],
        );

        $this->assertValidationFailure(
            fn () => $service->recordSalaryChange($contract, array_merge($valid, ['reason' => ' ab ']), $ownerA),
            ['reason' => 'دلیل تغییر مزد را کامل‌تر بنویسید.'],
        );

        $this->assertValidationFailure(
            fn () => $service->recordSalaryChange($contract, array_merge($valid, ['effective_date' => '2023-12-31']), $ownerA),
            ['effective_date' => 'تاریخ اثر تغییر مزد نمی‌تواند قبل از شروع قرارداد باشد.'],
        );

        $this->assertValidationFailure(
            fn () => $service->recordSalaryChange($contract, array_merge($valid, [
                'new_base_rial' => 100_000_000,
                'effective_date' => '2024-06-01',
            ]), $ownerA),
            ['new_base_rial' => 'مزد جدید با مزد فعلی در این تاریخ یکسان است.'],
        );

        $bounded = $this->makeContract($companyA, $employee, [
            'contract_no' => 'CT-BOUNDED',
            'start_date' => '2024-01-01',
            'end_date' => '2024-12-31',
        ]);
        $this->assertValidationFailure(
            fn () => $service->recordSalaryChange($bounded, $valid, $ownerA),
            ['effective_date' => 'تاریخ اثر تغییر مزد نمی‌تواند بعد از پایان قرارداد باشد.'],
        );

        $cancelled = $this->makeContract($companyA, $employee, [
            'contract_no' => 'CT-CANCELLED-PAY',
            'status' => 'cancelled',
        ]);
        $this->assertValidationFailure(
            fn () => $service->recordSalaryChange($cancelled, $valid, $ownerA),
            ['effective_date' => 'برای قرارداد لغوشده نمی‌توان تغییر مزد ثبت کرد.'],
        );

        $recorded = $service->recordSalaryChange($contract, $valid, $ownerA);
        $this->assertTrue($recorded->exists);
        $this->assertSame($ownerA->id, $recorded->approved_by);
        $this->assertNotNull($recorded->approved_at);
        $this->assertSame(100_000_000, $recorded->old_base_rial);
        $this->assertSame(120_000_000, $recorded->new_base_rial);

        $forwardOnly = 'تغییر مزد باید بعد از آخرین تغییر ثبت‌شده باشد؛ برای اصلاح سابقه با حسابدار هماهنگ کنید.';

        $this->assertValidationFailure(
            fn () => $service->recordSalaryChange($contract, [
                'new_base_rial' => 130_000_000,
                'effective_date' => '2024-12-01',
                'reason' => 'تغییر بازگشتی',
            ], $ownerA),
            ['effective_date' => $forwardOnly],
        );

        $this->assertValidationFailure(
            fn () => $service->recordSalaryChange($contract, [
                'new_base_rial' => 130_000_000,
                'effective_date' => '2025-01-01',
                'reason' => 'تکرار تاریخ',
            ], $ownerA),
            ['effective_date' => $forwardOnly],
        );

        $this->assertSame(1, SalaryChange::withoutGlobalScopes()->where('contract_id', $contract->id)->count());
    }

    public function test_owner_can_record_salary_change_with_approved_at_audit_payload(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee, [
            'start_date' => '2024-01-01',
            'end_date' => null,
            'base_salary_rial' => 100_000_000,
        ]);

        $this->actingAs($owner)
            ->post("/contracts/{$contract->id}/salary-changes", [
                'new_base_rial' => 120_000_000,
                'effective_date' => '2025-01-01',
                'reason' => 'افزایش سالانه قرارداد',
            ])
            ->assertRedirect("/contracts/{$contract->id}")
            ->assertSessionHasNoErrors();

        $change = SalaryChange::withoutGlobalScopes()->firstOrFail();
        $this->assertSame($company->id, $change->company_id);
        $this->assertSame($employee->id, $change->employee_id);
        $this->assertSame($contract->id, $change->contract_id);
        $this->assertSame(100_000_000, $change->old_base_rial);
        $this->assertSame(120_000_000, $change->new_base_rial);
        $this->assertSame($owner->id, $change->approved_by);
        $this->assertNotNull($change->approved_at);

        $audit = AuditLog::withoutGlobalScopes()
            ->where('action', 'salary_change.recorded')
            ->where('entity_id', $change->id)
            ->firstOrFail();

        $this->assertSame([
            'contract_id', 'old_base_rial', 'new_base_rial', 'effective_date',
            'reason', 'approved_by', 'approved_at',
        ], array_keys($audit->after_json));
        $this->assertSame($contract->id, $audit->after_json['contract_id']);
        $this->assertSame(100_000_000, $audit->after_json['old_base_rial']);
        $this->assertSame(120_000_000, $audit->after_json['new_base_rial']);
        $this->assertSame('2025-01-01', $audit->after_json['effective_date']);
        $this->assertSame('افزایش سالانه قرارداد', $audit->after_json['reason']);
        $this->assertSame($owner->id, $audit->after_json['approved_by']);
        $this->assertSame($change->approved_at->format('Y-m-d H:i:s'), $audit->after_json['approved_at']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $audit->after_json['approved_at']);
    }

    public function test_salary_change_history_is_append_only_at_model_layer(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee);
        $base = [
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_id' => $contract->id,
            'old_base_rial' => 100_000_000,
            'new_base_rial' => 110_000_000,
            'effective_date' => '2025-01-01',
            'reason' => 'افزایش نمونه',
            'approved_by' => $owner->id,
            'approved_at' => now(),
        ];

        foreach ([
            ['approved_by' => null],
            ['approved_at' => null],
            ['reason' => '   '],
            ['new_base_rial' => 0],
            ['old_base_rial' => 0],
            ['effective_date' => null],
        ] as $overrides) {
            $this->assertLogicFailure(fn () => (new SalaryChange(array_merge($base, $overrides)))->save());
        }

        $this->assertSame(0, SalaryChange::withoutGlobalScopes()->count());

        $change = SalaryChange::factory()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_id' => $contract->id,
            'effective_date' => '2025-01-01',
        ]);

        $this->assertNotNull($change->approved_by);
        $this->assertNotNull($change->approved_at);
        $this->assertTrue(User::query()->whereKey($change->approved_by)->exists());

        $change->new_base_rial = 130_000_000;
        $this->assertLogicFailure(fn () => $change->save());
        $this->assertSame(110_000_000, $change->fresh()->new_base_rial);

        $fresh = $change->fresh();
        $this->assertLogicFailure(fn () => $fresh->delete());
        $this->assertSame(1, SalaryChange::withoutGlobalScopes()->whereKey($change->id)->count());
    }

    public function test_unapproved_legacy_salary_change_is_ignored_by_base_salary_and_resolver(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee, [
            'start_date' => '2024-01-01',
            'end_date' => null,
            'base_salary_rial' => 100_000_000,
        ]);

        DB::table('salary_changes')->insert([
            [
                'company_id' => $company->id,
                'employee_id' => $employee->id,
                'contract_id' => $contract->id,
                'old_base_rial' => 100_000_000,
                'new_base_rial' => 150_000_000,
                'effective_date' => '2024-06-01',
                'reason' => 'رکورد قدیمی بدون تأیید',
                'approved_by' => null,
                'approved_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'company_id' => $company->id,
                'employee_id' => $employee->id,
                'contract_id' => $contract->id,
                'old_base_rial' => 150_000_000,
                'new_base_rial' => 160_000_000,
                'effective_date' => '2024-07-01',
                'reason' => 'رکورد قدیمی بدون زمان تأیید',
                'approved_by' => $owner->id,
                'approved_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);

        $service = app(ContractService::class);
        $approved = $service->recordSalaryChange($contract, [
            'new_base_rial' => 120_000_000,
            'effective_date' => '2025-01-01',
            'reason' => 'افزایش تأییدشده',
        ], $owner);

        $this->assertSame(100_000_000, $approved->old_base_rial);
        $this->assertSame(120_000_000, $approved->new_base_rial);

        $contract = Contract::withoutGlobalScopes()->findOrFail($contract->id);
        $resolver = app(CompensationResolver::class);

        $this->assertSame(100_000_000, $contract->baseSalaryOn(CarbonImmutable::parse('2024-12-31')));
        $this->assertSame(120_000_000, $contract->baseSalaryOn(CarbonImmutable::parse('2025-01-01')));
        $this->assertSame(100_000_000, $resolver->resolve($contract, '2024-12-31')['base_salary_rial']);
        $this->assertSame(120_000_000, $resolver->resolve($contract, '2025-01-01')['base_salary_rial']);

        $contract->load('salaryChanges');
        $this->assertCount(3, $contract->salaryChanges);
        $this->assertSame(100_000_000, $contract->baseSalaryOn(CarbonImmutable::parse('2024-12-31')));
        $this->assertSame(120_000_000, $contract->baseSalaryOn(CarbonImmutable::parse('2025-01-01')));
    }

    public function test_compensation_resolver_resolves_effective_salary_and_allowances_with_historical_stability(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $otherEmployee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee, [
            'start_date' => '2024-01-01',
            'end_date' => null,
            'base_salary_rial' => 100_000_000,
        ]);

        $typeA = $this->makeAllowanceType($company, [
            'code' => 'A-HOUSING',
            'name' => 'کمک‌هزینهٔ مسکن',
            'calc_type' => 'fixed',
            'taxable' => false,
            'insurable' => true,
            'effective_from' => '2024-01-01',
            'effective_to' => null,
        ]);
        $typeB = $this->makeAllowanceType($company, [
            'code' => 'B-PERCENT',
            'name' => 'فوق‌العادهٔ درصدی',
            'calc_type' => 'percent',
            'taxable' => true,
            'insurable' => false,
            'effective_from' => '2024-01-01',
            'effective_to' => null,
            'source_note' => 'دادهٔ ساختگی نمونه',
        ]);
        $typeC = $this->makeAllowanceType($company, [
            'code' => 'C-TERM',
            'name' => 'کمک موقت',
            'calc_type' => 'fixed',
            'taxable' => false,
            'insurable' => false,
            'effective_from' => '2024-01-01',
            'effective_to' => '2024-12-31',
        ]);
        $typeLate = $this->makeAllowanceType($company, [
            'code' => 'D-LATE',
            'name' => 'کمک متأخر',
            'calc_type' => 'fixed',
            'effective_from' => '2024-01-01',
            'effective_to' => null,
        ]);
        $typeUnused = $this->makeAllowanceType($company, [
            'code' => 'E-UNUSED',
            'name' => 'نوع بی‌استفاده',
            'calc_type' => 'fixed',
            'effective_from' => '2024-01-01',
            'effective_to' => null,
        ]);

        $service = app(ContractService::class);
        $allowanceB = $service->addAllowance($contract, [
            'allowance_type_id' => $typeB->id,
            'percent' => '12.34',
            'effective_from' => '2024-06-01',
            'effective_to' => null,
            'source' => 'بند درصدی نمونه',
        ]);
        $allowanceA = $service->addAllowance($contract, [
            'allowance_type_id' => $typeA->id,
            'amount_rial' => 10_000_000,
            'effective_from' => '2024-01-01',
            'effective_to' => null,
            'source' => 'بند مسکن نمونه',
        ]);
        $allowanceC = $service->addAllowance($contract, [
            'allowance_type_id' => $typeC->id,
            'amount_rial' => 5_000_000,
            'effective_from' => '2024-01-01',
            'effective_to' => '2024-12-31',
            'source' => 'بند موقت نمونه',
        ]);

        $otherContract = $this->makeContract($company, $otherEmployee, [
            'contract_no' => 'CT-OTHER-CONTRACT',
            'start_date' => '2024-01-01',
            'end_date' => null,
        ]);
        $service->addAllowance($otherContract, [
            'allowance_type_id' => $typeA->id,
            'amount_rial' => 9_000_000,
            'effective_from' => '2024-01-01',
            'effective_to' => null,
            'source' => 'بند قرارداد دیگر',
        ]);

        $resolver = app(CompensationResolver::class);
        $date = '2024-07-01';
        $before = $resolver->resolve($contract, $date);

        $this->assertSame($contract->id, $before['contract_id']);
        $this->assertSame($date, $before['effective_on']);
        $this->assertSame(100_000_000, $before['base_salary_rial']);
        $this->assertSame(['A-HOUSING', 'B-PERCENT', 'C-TERM'], array_column($before['allowances'], 'code'));
        $this->assertCount(3, $before['allowances']);

        $expectedKeys = [
            'contract_allowance_id', 'allowance_type_id', 'code', 'name',
            'calc_type', 'taxable', 'insurable', 'amount_rial', 'percent',
            'effective_from', 'effective_to', 'source',
        ];
        $this->assertSame($expectedKeys, array_keys($before['allowances'][0]));
        $this->assertSame($expectedKeys, array_keys($before['allowances'][1]));
        $this->assertSame($expectedKeys, array_keys($before['allowances'][2]));

        $this->assertSame($allowanceA->id, $before['allowances'][0]['contract_allowance_id']);
        $this->assertSame($typeA->id, $before['allowances'][0]['allowance_type_id']);
        $this->assertSame('کمک‌هزینهٔ مسکن', $before['allowances'][0]['name']);
        $this->assertSame('fixed', $before['allowances'][0]['calc_type']);
        $this->assertFalse($before['allowances'][0]['taxable']);
        $this->assertTrue($before['allowances'][0]['insurable']);
        $this->assertSame(10_000_000, $before['allowances'][0]['amount_rial']);
        $this->assertNull($before['allowances'][0]['percent']);
        $this->assertSame('2024-01-01', $before['allowances'][0]['effective_from']);
        $this->assertNull($before['allowances'][0]['effective_to']);
        $this->assertSame('بند مسکن نمونه', $before['allowances'][0]['source']);

        $this->assertSame($allowanceB->id, $before['allowances'][1]['contract_allowance_id']);
        $this->assertSame('percent', $before['allowances'][1]['calc_type']);
        $this->assertTrue($before['allowances'][1]['taxable']);
        $this->assertFalse($before['allowances'][1]['insurable']);
        $this->assertNull($before['allowances'][1]['amount_rial']);
        $this->assertSame('12.34', $before['allowances'][1]['percent']);
        $this->assertSame('2024-06-01', $before['allowances'][1]['effective_from']);
        $this->assertNull($before['allowances'][1]['effective_to']);
        $this->assertSame('بند درصدی نمونه', $before['allowances'][1]['source']);

        $this->assertSame($allowanceC->id, $before['allowances'][2]['contract_allowance_id']);
        $this->assertSame('2024-12-31', $before['allowances'][2]['effective_to']);

        $march = $resolver->resolve($contract, CarbonImmutable::parse('2024-03-01'));
        $this->assertSame(['A-HOUSING', 'C-TERM'], array_column($march['allowances'], 'code'));

        $today = CarbonImmutable::now()->startOfDay()->toDateString();
        $service->recordSalaryChange($contract, [
            'new_base_rial' => 120_000_000,
            'effective_date' => '2024-09-01',
            'reason' => 'افزایش اول',
        ], $owner);
        $service->recordSalaryChange($contract, [
            'new_base_rial' => 150_000_000,
            'effective_date' => $today,
            'reason' => 'افزایش دوم',
        ], $owner);
        $service->addAllowance($contract, [
            'allowance_type_id' => $typeLate->id,
            'amount_rial' => 7_000_000,
            'effective_from' => '2024-10-01',
            'effective_to' => null,
            'source' => 'بند متأخر نمونه',
        ]);
        app(AllowanceTypeService::class)->update($typeUnused, ['name' => 'نام ویرایش‌شده']);

        $after = $resolver->resolve($contract, $date);
        $this->assertSame($before, $after);
        $this->assertSame(
            $before['base_salary_rial'],
            $contract->baseSalaryOn(CarbonImmutable::parse($date)),
        );

        $october = $resolver->resolve($contract, '2024-10-15');
        $this->assertSame(120_000_000, $october['base_salary_rial']);
        $this->assertSame(
            ['A-HOUSING', 'B-PERCENT', 'C-TERM', 'D-LATE'],
            array_column($october['allowances'], 'code'),
        );

        $afterTerm = $resolver->resolve($contract, '2025-01-01');
        $this->assertSame(120_000_000, $afterTerm['base_salary_rial']);
        $this->assertSame(
            ['A-HOUSING', 'B-PERCENT', 'D-LATE'],
            array_column($afterTerm['allowances'], 'code'),
        );

        $default = $resolver->resolve($contract);
        $this->assertSame($today, $default['effective_on']);
        $this->assertSame(150_000_000, $default['base_salary_rial']);
        $this->assertSame(
            ['A-HOUSING', 'B-PERCENT', 'D-LATE'],
            array_column($default['allowances'], 'code'),
        );

        try {
            $resolver->resolve($contract, 'not-a-date');
            $this->fail('Expected InvalidFormatException for an invalid date.');
        } catch (InvalidFormatException $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }
    }

    public function test_contract_display_status_respects_stored_ended_status(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $today = CarbonImmutable::now()->startOfDay();

        $ended = $this->makeContract($company, $employee, [
            'status' => 'ended',
            'start_date' => $today->addDay()->toDateString(),
            'end_date' => $today->addMonth()->toDateString(),
        ]);
        $draft = $this->makeContract($company, $employee, [
            'status' => 'draft',
            'start_date' => $today->subMonth()->toDateString(),
            'end_date' => $today->addMonth()->toDateString(),
        ]);
        $cancelled = $this->makeContract($company, $employee, [
            'status' => 'cancelled',
            'start_date' => $today->subMonth()->toDateString(),
            'end_date' => $today->addMonth()->toDateString(),
        ]);
        $upcoming = $this->makeContract($company, $employee, [
            'status' => 'active',
            'start_date' => $today->addDay()->toDateString(),
            'end_date' => null,
        ]);
        $expired = $this->makeContract($company, $employee, [
            'status' => 'active',
            'start_date' => $today->subYear()->toDateString(),
            'end_date' => $today->subDay()->toDateString(),
        ]);
        $current = $this->makeContract($company, $employee, [
            'status' => 'active',
            'start_date' => $today->toDateString(),
            'end_date' => $today->toDateString(),
        ]);

        $this->assertSame('ended', $ended->displayStatus());
        $this->assertSame('draft', $draft->displayStatus());
        $this->assertSame('cancelled', $cancelled->displayStatus());
        $this->assertSame('upcoming', $upcoming->displayStatus());
        $this->assertSame('expired', $expired->displayStatus());
        $this->assertSame('current', $current->displayStatus());
        $this->assertArrayHasKey($ended->displayStatus(), Contract::STATUS_LABELS);
    }

    public function test_contract_show_hides_write_forms_for_cancelled_contract_and_keeps_history_visible(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee, [
            'contract_no' => 'CT-CANCELLED-UI',
            'status' => 'cancelled',
            'start_date' => '2024-01-01',
            'end_date' => null,
        ]);
        $type = $this->makeAllowanceType($company, [
            'code' => 'SYN-UI',
            'name' => 'مزایای نمایشی',
        ]);
        $allowance = $this->makeAllowance($contract, $type, [
            'amount_rial' => 8_000_000,
            'effective_from' => '2024-02-01',
            'source' => 'بند تاریخی مزایا',
        ]);
        SalaryChange::factory()->create([
            'company_id' => $company->id,
            'employee_id' => $employee->id,
            'contract_id' => $contract->id,
            'old_base_rial' => 100_000_000,
            'new_base_rial' => 110_000_000,
            'effective_date' => '2024-06-01',
            'reason' => 'دلیل تاریخی تغییر',
            'approved_by' => $owner->id,
            'approved_at' => now(),
        ]);

        $response = $this->actingAs($owner)->get("/contracts/{$contract->id}");
        $response->assertOk();
        $response->assertSee('این قرارداد لغوشده است؛ امکان افزودن یا ویرایش مزایا و ثبت تغییر مزد وجود ندارد.');
        $response->assertSee('مزایای قرارداد');
        $response->assertSee('تاریخچهٔ تغییر مزد');
        $response->assertSee('مزایای نمایشی');
        $response->assertSee('بند تاریخی مزایا');
        $response->assertSee('دلیل تاریخی تغییر');
        $response->assertSee($owner->name);
        $response->assertDontSee('افزودن مقدار مزایا');
        $response->assertDontSee('ثبت با تأیید من');
        $response->assertDontSee('ثبت تغییر مزد فقط توسط تأییدکنندهٔ مجاز انجام می‌شود.');
        $response->assertDontSee(route('contracts.allowances.store', $contract), false);
        $response->assertDontSee(route('contracts.allowances.update', [$contract, $allowance]), false);
        $response->assertDontSee(route('contracts.salary-changes.store', $contract), false);
        $response->assertDontSee('allowance-editor-', false);
    }

    public function test_contract_show_renders_allowance_value_label_and_uses_compensation_resolver(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $owner = $this->makeUser($company, 'owner');
        $contract = $this->makeContract($company, $employee, [
            'start_date' => '2024-01-01',
            'end_date' => null,
            'base_salary_rial' => 100_000_000,
        ]);
        $fixedType = $this->makeAllowanceType($company, [
            'code' => 'SYN-FIXED-UI',
            'name' => 'مبلغی نمایشی',
            'calc_type' => 'fixed',
        ]);
        $percentType = $this->makeAllowanceType($company, [
            'code' => 'SYN-PCT-UI',
            'name' => 'درصدی نمایشی',
            'calc_type' => 'percent',
        ]);
        $fixedAllowance = $this->makeAllowance($contract, $fixedType, [
            'amount_rial' => 12_000_000,
            'effective_from' => '2024-02-01',
            'source' => 'بند نمایش مبلغ',
        ]);
        $percentAllowance = $this->makeAllowance($contract, $percentType, [
            'amount_rial' => null,
            'percent' => '12.34',
            'effective_from' => '2024-02-01',
            'source' => 'بند نمایش درصد',
        ]);

        $this->mock(CompensationResolver::class, function ($mock) use ($contract): void {
            $mock->shouldReceive('resolve')
                ->once()
                ->with(Mockery::on(fn ($argument) => $argument instanceof Contract && $argument->id === $contract->id))
                ->andReturn([
                    'contract_id' => $contract->id,
                    'effective_on' => '2024-01-01',
                    'base_salary_rial' => 777_000_000,
                    'allowances' => [],
                ]);
        });

        $response = $this->actingAs($owner)->get("/contracts/{$contract->id}");
        $response->assertOk();
        $response->assertSee($this->faDigits($fixedAllowance->valueLabel()));
        $response->assertSee($this->faDigits($percentAllowance->valueLabel()));
        $response->assertSee($this->faDigits(number_format(777_000_000)));
    }

    public function test_cross_tenant_contract_allowance_and_salary_change_writes_fail_closed(): void
    {
        $companyA = $this->makeCompany();
        $companyB = $this->makeCompany();
        $employeeA = $this->makeEmployee($companyA);
        $otherEmployeeA = $this->makeEmployee($companyA);
        $ownerA = $this->makeUser($companyA, 'owner');
        $ownerB = $this->makeUser($companyB, 'owner');
        $contractA = $this->makeContract($companyA, $employeeA, ['contract_no' => 'CT-A']);
        $contractA2 = $this->makeContract($companyA, $otherEmployeeA, ['contract_no' => 'CT-A2']);
        $typeA = $this->makeAllowanceType($companyA, ['code' => 'SYN-A']);
        $typeB = $this->makeAllowanceType($companyB, ['code' => 'SYN-B']);
        $allowanceA = $this->makeAllowance($contractA, $typeA, [
            'amount_rial' => 5_000_000,
            'effective_from' => '2024-01-01',
            'source' => 'بند شرکت الف',
        ]);
        $allowanceA2 = $this->makeAllowance($contractA2, $typeA, [
            'amount_rial' => 4_000_000,
            'effective_from' => '2024-01-01',
            'source' => 'بند قرارداد دوم',
        ]);
        $payload = [
            'allowance_type_id' => $typeA->id,
            'amount_rial' => 9_000_000,
            'effective_from' => '2024-06-01',
            'effective_to' => null,
            'source' => 'بند تازه',
        ];
        $salaryPayload = [
            'new_base_rial' => 120_000_000,
            'effective_date' => '2025-01-01',
            'reason' => 'افزایش تازه',
        ];

        $this->actingAs($ownerB)->get("/contracts/{$contractA->id}")->assertNotFound();
        $this->actingAs($ownerB)->post("/contracts/{$contractA->id}/allowances", $payload)->assertNotFound();
        $this->actingAs($ownerB)
            ->put("/contracts/{$contractA->id}/allowances/{$allowanceA->id}", $payload)
            ->assertNotFound();
        $this->actingAs($ownerB)->post("/contracts/{$contractA->id}/salary-changes", $salaryPayload)->assertNotFound();

        $this->assertSame(5_000_000, $allowanceA->refresh()->amount_rial);
        $this->assertSame(0, SalaryChange::withoutGlobalScopes()->where('contract_id', $contractA->id)->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'salary_change.recorded')->count());
        $this->assertSame(0, AuditLog::withoutGlobalScopes()->where('action', 'contract_allowance.updated')->count());

        $this->actingAs($ownerA)
            ->put("/contracts/{$contractA->id}/allowances/{$allowanceA2->id}", $payload)
            ->assertNotFound();
        $this->assertSame(4_000_000, $allowanceA2->refresh()->amount_rial);

        $service = app(ContractService::class);
        try {
            $service->addAllowance($contractA, [
                'allowance_type_id' => $typeB->id,
                'amount_rial' => 9_000_000,
                'effective_from' => '2024-06-01',
                'source' => 'بند نوع شرکت دیگر',
            ]);
            $this->fail('Expected ModelNotFoundException for a foreign allowance type.');
        } catch (ModelNotFoundException $exception) {
            $this->assertNotSame('', $exception->getMessage());
        }

        $this->assertSame(1, ContractAllowance::withoutGlobalScopes()->where('contract_id', $contractA->id)->count());
    }

    public function test_contract_and_allowance_type_policies_deny_deletion_for_every_role(): void
    {
        $company = $this->makeCompany();
        $employee = $this->makeEmployee($company);
        $contract = $this->makeContract($company, $employee);
        $type = $this->makeAllowanceType($company);

        foreach (['owner', 'accountant', 'hr'] as $role) {
            $user = $this->makeUser($company, $role);
            $this->assertFalse($user->can('delete', $contract), "Role [{$role}] must not delete contracts.");
            $this->assertFalse($user->can('delete', $type), "Role [{$role}] must not delete allowance types.");
        }
    }

    public function test_contract_demo_seeder_routes_synthetic_rows_through_services_and_is_idempotent(): void
    {
        $this->seed(DemoDataSeeder::class);

        $company = Company::withoutGlobalScopes()->where('national_id', '10101010101')->firstOrFail();
        $owner = User::query()->where('email', 'owner@kabin.test')->firstOrFail();

        $rowCounts = fn (): array => [
            'allowance_types' => AllowanceType::withoutGlobalScopes()->count(),
            'contracts' => Contract::withoutGlobalScopes()->count(),
            'contract_allowances' => ContractAllowance::withoutGlobalScopes()->count(),
            'salary_changes' => SalaryChange::withoutGlobalScopes()->count(),
        ];
        $auditCounts = fn (): array => [
            'allowance_type.created' => AuditLog::withoutGlobalScopes()->where('action', 'allowance_type.created')->count(),
            'contract.created' => AuditLog::withoutGlobalScopes()->where('action', 'contract.created')->count(),
            'contract_allowance.created' => AuditLog::withoutGlobalScopes()->where('action', 'contract_allowance.created')->count(),
            'salary_change.recorded' => AuditLog::withoutGlobalScopes()->where('action', 'salary_change.recorded')->count(),
        ];

        $this->assertSame([
            'allowance_types' => 2,
            'contracts' => 6,
            'contract_allowances' => 2,
            'salary_changes' => 1,
        ], $rowCounts());
        $this->assertSame([
            'allowance_type.created' => 2,
            'contract.created' => 6,
            'contract_allowance.created' => 2,
            'salary_change.recorded' => 1,
        ], $auditCounts());

        foreach (AllowanceType::withoutGlobalScopes()->get() as $type) {
            $this->assertStringContainsString('دادهٔ ساختگی نمونه', (string) $type->source_note);
        }

        foreach (ContractAllowance::withoutGlobalScopes()->get() as $allowance) {
            $this->assertStringContainsString('دادهٔ ساختگی نمونه', (string) $allowance->source);
        }

        $change = SalaryChange::withoutGlobalScopes()->firstOrFail();
        $this->assertSame($company->id, $change->company_id);
        $this->assertSame($owner->id, $change->approved_by);
        $this->assertNotNull($change->approved_at);
        $this->assertSame(150_000_000, $change->old_base_rial);
        $this->assertSame(180_000_000, $change->new_base_rial);
        $this->assertStringContainsString('ساختگی', $change->reason);

        $changeAudit = AuditLog::withoutGlobalScopes()
            ->where('action', 'salary_change.recorded')
            ->where('entity_id', $change->id)
            ->firstOrFail();
        $this->assertSame($owner->id, $changeAudit->after_json['approved_by']);
        $this->assertSame($change->approved_at->format('Y-m-d H:i:s'), $changeAudit->after_json['approved_at']);

        $this->seed(ContractDemoSeeder::class);

        $this->assertSame([
            'allowance_types' => 2,
            'contracts' => 6,
            'contract_allowances' => 2,
            'salary_changes' => 1,
        ], $rowCounts());
        $this->assertSame([
            'allowance_type.created' => 2,
            'contract.created' => 6,
            'contract_allowance.created' => 2,
            'salary_change.recorded' => 1,
        ], $auditCounts());
    }
}
