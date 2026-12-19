<?php

namespace App\Services\People;

use App\Models\AuditLog;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;

final class EmployeeService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $companyId, array $data): Employee
    {
        return DB::transaction(function () use ($data, $companyId): Employee {
            $employee = new Employee(collect($data)->except(['national_id', 'bank_account', 'sheba'])->all());
            $employee->company_id = $companyId;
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
        $auditFields = [
            'employee_no', 'first_name', 'last_name', 'status', 'hire_date', 'termination_date',
            'bank_name', 'bank_account_last4', 'sheba_last4',
        ];
        $before = $employee->only($auditFields);
        $statusBefore = $employee->status;

        DB::transaction(function () use ($employee, $data, $before, $auditFields, $statusBefore): void {
            $employee->fill(collect($data)->except(['national_id', 'bank_account', 'sheba'])->all());

            if (filled($data['national_id'] ?? null)) {
                $employee->setNationalId($data['national_id']);
            }

            if (filled($data['bank_account'] ?? null)) {
                $employee->setBankAccount($data['bank_account']);
            }

            if (filled($data['sheba'] ?? null)) {
                $employee->setSheba($data['sheba']);
            }

            $employee->save();

            AuditLog::record(
                action: 'employee.updated',
                entityType: Employee::class,
                entityId: $employee->id,
                companyId: $employee->company_id,
                before: $before,
                after: $employee->only($auditFields),
            );

            if ($statusBefore !== $employee->status) {
                AuditLog::record(
                    action: 'employee.status_changed',
                    entityType: Employee::class,
                    entityId: $employee->id,
                    companyId: $employee->company_id,
                    before: ['status' => $statusBefore],
                    after: ['status' => $employee->status],
                );
            }
        });

        return $employee;
    }
}
