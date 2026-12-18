<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Http\Requests\People\StoreDependentRequest;
use App\Http\Requests\People\UpdateDependentRequest;
use App\Models\AuditLog;
use App\Models\Dependent;
use App\Models\Employee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

class DependentController extends Controller
{
    public function store(StoreDependentRequest $request, Employee $employee): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($employee, $data): void {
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
        });

        return redirect()
            ->route('employees.show', $employee)
            ->with('status', 'وابستهٔ تحت تکفل ثبت شد.');
    }

    public function update(UpdateDependentRequest $request, Employee $employee, Dependent $dependent): RedirectResponse
    {
        abort_unless($dependent->employee_id === $employee->id, 404);
        $this->authorize('update', $dependent);

        $data = $request->validated();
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

        return redirect()
            ->route('employees.show', $employee)
            ->with('status', 'وابستهٔ تحت تکفل به‌روزرسانی شد.');
    }

    public function destroy(Employee $employee, Dependent $dependent): RedirectResponse
    {
        abort_unless($dependent->employee_id === $employee->id, 404);
        $this->authorize('delete', $dependent);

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

        return redirect()
            ->route('employees.show', $employee)
            ->with('status', 'وابستهٔ تحت تکفل حذف شد.');
    }
}
