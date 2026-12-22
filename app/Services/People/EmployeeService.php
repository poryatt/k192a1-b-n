<?php

namespace App\Services\People;

use App\Models\AuditLog;
use App\Models\Employee;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EmployeeService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $companyId, array $data): Employee
    {
        return DB::transaction(function () use ($data, $companyId): Employee {
            $status = (string) ($data['status'] ?? 'active');
            $hireDate = $this->dateString($data['hire_date'] ?? null);
            $terminationDate = $this->dateString($data['termination_date'] ?? null);

            $this->assertTerminationConsistent($status, $hireDate, $terminationDate);

            if (filled($data['bank_account'] ?? null)) {
                $this->assertBankAccountAvailable($companyId, (string) $data['bank_account']);
            }

            if (filled($data['sheba'] ?? null)) {
                $this->assertShebaAvailable($companyId, (string) $data['sheba']);
            }

            $employee = new Employee(collect($data)->except(['national_id', 'bank_account', 'sheba'])->all());
            $employee->company_id = $companyId;
            $employee->status = $status;
            $employee->setNationalId($data['national_id']);

            if (filled($data['bank_account'] ?? null)) {
                $employee->setBankAccount($data['bank_account']);
            }

            if (filled($data['sheba'] ?? null)) {
                $employee->setSheba($data['sheba']);
            }

            $employee->save();

            AuditLog::record(
                action: 'employee.created',
                entityType: Employee::class,
                entityId: $employee->id,
                companyId: $employee->company_id,
                after: $employee->only([
                    'employee_no', 'first_name', 'last_name', 'status', 'hire_date',
                    'bank_account_last4', 'sheba_last4',
                ]),
            );

            return $employee;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Employee $employee, array $data): Employee
    {
        return DB::transaction(function () use ($employee, $data): Employee {
            $locked = Employee::query()->whereKey($employee->id)->lockForUpdate()->firstOrFail();

            $auditFields = [
                'employee_no', 'first_name', 'last_name', 'status', 'hire_date', 'termination_date',
                'bank_name', 'bank_account_last4', 'sheba_last4',
            ];
            $before = $locked->only($auditFields);
            $statusBefore = (string) $locked->status;

            $statusAfter = (string) ($data['status'] ?? $statusBefore);
            $hireDate = $this->dateString(
                array_key_exists('hire_date', $data) ? $data['hire_date'] : $locked->hire_date,
            );
            $terminationDate = $this->dateString(
                array_key_exists('termination_date', $data) ? $data['termination_date'] : $locked->termination_date,
            );

            $this->assertTransitionAllowed($statusBefore, $statusAfter);
            $this->assertTerminationConsistent($statusAfter, $hireDate, $terminationDate);

            if (filled($data['bank_account'] ?? null)) {
                $this->assertBankAccountAvailable($locked->company_id, (string) $data['bank_account'], $locked->id);
            }

            if (filled($data['sheba'] ?? null)) {
                $this->assertShebaAvailable($locked->company_id, (string) $data['sheba'], $locked->id);
            }

            $locked->fill(collect($data)->except(['national_id', 'bank_account', 'sheba'])->all());
            $locked->status = $statusAfter;

            if (filled($data['national_id'] ?? null)) {
                $locked->setNationalId($data['national_id']);
            }

            if (filled($data['bank_account'] ?? null)) {
                $locked->setBankAccount($data['bank_account']);
            }

            if (filled($data['sheba'] ?? null)) {
                $locked->setSheba($data['sheba']);
            }

            $locked->save();

            AuditLog::record(
                action: 'employee.updated',
                entityType: Employee::class,
                entityId: $locked->id,
                companyId: $locked->company_id,
                before: $before,
                after: $locked->only($auditFields),
            );

            if ($statusBefore !== $locked->status) {
                AuditLog::record(
                    action: 'employee.status_changed',
                    entityType: Employee::class,
                    entityId: $locked->id,
                    companyId: $locked->company_id,
                    before: ['status' => $statusBefore],
                    after: ['status' => $locked->status],
                );
            }

            return $locked;
        });
    }

    public function isActiveOn(Employee $employee, CarbonInterface $date): bool
    {
        if ($employee->status !== 'active') {
            return false;
        }

        $hireDate = $employee->hire_date?->format('Y-m-d');

        if ($hireDate === null || $date->format('Y-m-d') < $hireDate) {
            return false;
        }

        $terminationDate = $employee->termination_date?->format('Y-m-d');

        return $terminationDate === null || $date->format('Y-m-d') <= $terminationDate;
    }

    private function assertTransitionAllowed(string $before, string $after): void
    {
        if ($before === $after) {
            return;
        }

        $allowed = [
            'active' => ['suspended', 'terminated'],
            'suspended' => ['active', 'terminated'],
            'terminated' => [],
        ];

        if (! in_array($after, $allowed[$before] ?? [], true)) {
            throw ValidationException::withMessages([
                'status' => 'پروندهٔ پایان‌همکاری‌شده قابل بازگشایی نیست؛ تغییر وضعیت به فعال یا معلق مجاز نیست.',
            ]);
        }
    }

    private function assertTerminationConsistent(string $status, ?string $hireDate, ?string $terminationDate): void
    {
        if ($status === 'terminated') {
            if ($terminationDate === null) {
                throw ValidationException::withMessages([
                    'termination_date' => 'برای وضعیت «پایان همکاری»، ثبت تاریخ پایان همکاری الزامی است.',
                ]);
            }

            if ($hireDate !== null && $terminationDate < $hireDate) {
                throw ValidationException::withMessages([
                    'termination_date' => 'تاریخ پایان همکاری نمی‌تواند قبل از تاریخ استخدام باشد.',
                ]);
            }

            return;
        }

        if ($terminationDate !== null) {
            throw ValidationException::withMessages([
                'termination_date' => 'تاریخ پایان همکاری فقط برای وضعیت «پایان همکاری» مجاز است.',
            ]);
        }
    }

    private function assertBankAccountAvailable(int $companyId, string $bankAccount, ?int $ignoreId = null): void
    {
        $query = Employee::query()
            ->where('company_id', $companyId)
            ->where('bank_account_hash', Employee::hashBankAccount($bankAccount));

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'bank_account' => 'این شماره حساب در این شرکت برای کارمند دیگری ثبت شده است.',
            ]);
        }
    }

    private function assertShebaAvailable(int $companyId, string $sheba, ?int $ignoreId = null): void
    {
        $query = Employee::query()
            ->where('company_id', $companyId)
            ->where('sheba_hash', Employee::hashSheba($sheba));

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'sheba' => 'این شماره شبا در این شرکت برای کارمند دیگری ثبت شده است.',
            ]);
        }
    }

    private function dateString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return CarbonImmutable::parse((string) $value)->format('Y-m-d');
    }
}
