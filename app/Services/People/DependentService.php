<?php

namespace App\Services\People;

use App\Models\AuditLog;
use App\Models\Dependent;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;

final class DependentService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Employee $employee, array $data): Dependent
    {
        return DB::transaction(function () use ($employee, $data): Dependent {
            $dependent = new Dependent([
                'company_id' => $employee->company_id,
                'employee_id' => $employee->id,
                'name' => $data['name'],
                'relation' => $data['relation'],
                'birth_date' => $data['birth_date'] ?? null,
                'is_insured' => (bool) ($data['is_insured'] ?? false),
            ]);

            if (filled($data['national_id'] ?? null)) {
                $dependent->setNationalId($data['national_id']);
            }

            $dependent->save();

            AuditLog::record(
                action: 'dependent.created',
                entityType: Dependent::class,
                entityId: $dependent->id,
                companyId: $dependent->company_id,
                after: $dependent->only(['employee_id', 'name', 'relation', 'birth_date', 'is_insured', 'national_id_last4']),
            );

            return $dependent;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(Dependent $dependent, array $data): Dependent
    {
        $auditFields = ['name', 'relation', 'birth_date', 'is_insured', 'national_id_last4'];
        $before = $dependent->only($auditFields);

        DB::transaction(function () use ($dependent, $data, $before, $auditFields): void {
            $dependent->fill([
                'name' => $data['name'],
                'relation' => $data['relation'],
                'birth_date' => $data['birth_date'] ?? null,
                'is_insured' => (bool) ($data['is_insured'] ?? false),
            ]);

            if (filled($data['national_id'] ?? null)) {
                $dependent->setNationalId($data['national_id']);
            }

            $dependent->save();

            AuditLog::record(
                action: 'dependent.updated',
                entityType: Dependent::class,
                entityId: $dependent->id,
                companyId: $dependent->company_id,
                before: $before,
                after: $dependent->only($auditFields),
            );
        });

        return $dependent;
    }

    public function delete(Dependent $dependent): void
    {
        DB::transaction(function () use ($dependent): void {
            $before = $dependent->only(['employee_id', 'name', 'relation', 'birth_date', 'is_insured', 'national_id_last4']);
            $dependent->delete();

            AuditLog::record(
                action: 'dependent.deleted',
                entityType: Dependent::class,
                entityId: $dependent->id,
                companyId: $dependent->company_id,
                before: $before,
            );
        });
    }
}
