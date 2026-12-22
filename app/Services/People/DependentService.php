<?php

namespace App\Services\People;

use App\Models\AuditLog;
use App\Models\Dependent;
use App\Models\Employee;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DependentService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(Employee $employee, array $data): Dependent
    {
        return DB::transaction(function () use ($employee, $data): Dependent {
            if (filled($data['national_id'] ?? null)) {
                $this->assertNationalIdAvailable($employee->company_id, (string) $data['national_id']);
            }

            $existingCount = Dependent::query()
                ->where('company_id', $employee->company_id)
                ->where('employee_id', $employee->id)
                ->count();

            if ($existingCount >= Dependent::MAX_PER_EMPLOYEE) {
                throw ValidationException::withMessages([
                    'dependents' => 'حداکثر ۱۰ وابسته برای هر کارمند قابل ثبت است.',
                ]);
            }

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
        return DB::transaction(function () use ($dependent, $data): Dependent {
            $locked = Dependent::query()->whereKey($dependent->id)->lockForUpdate()->firstOrFail();

            $auditFields = ['name', 'relation', 'birth_date', 'is_insured', 'national_id_last4'];
            $before = $locked->only($auditFields);

            if (filled($data['national_id'] ?? null)) {
                $this->assertNationalIdAvailable($locked->company_id, (string) $data['national_id'], $locked->id);
            }

            $locked->fill([
                'name' => $data['name'],
                'relation' => $data['relation'],
                'birth_date' => $data['birth_date'] ?? null,
                'is_insured' => (bool) ($data['is_insured'] ?? false),
            ]);

            if (filled($data['national_id'] ?? null)) {
                $locked->setNationalId($data['national_id']);
            }

            $locked->save();

            AuditLog::record(
                action: 'dependent.updated',
                entityType: Dependent::class,
                entityId: $locked->id,
                companyId: $locked->company_id,
                before: $before,
                after: $locked->only($auditFields),
            );

            return $locked;
        });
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

    private function assertNationalIdAvailable(int $companyId, string $nationalId, ?int $ignoreId = null): void
    {
        $query = Dependent::query()
            ->where('company_id', $companyId)
            ->where('national_id_hash', Dependent::hashNationalId($nationalId));

        if ($ignoreId !== null) {
            $query->whereKeyNot($ignoreId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'national_id' => 'کد ملی واردشده برای وابستهٔ دیگری در این شرکت ثبت شده است.',
            ]);
        }
    }
}
