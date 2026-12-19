<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Http\Requests\People\StoreDependentRequest;
use App\Http\Requests\People\UpdateDependentRequest;
use App\Models\Dependent;
use App\Models\Employee;
use App\Services\People\DependentService;
use Illuminate\Http\RedirectResponse;

class DependentController extends Controller
{
    public function __construct(private readonly DependentService $dependentService) {}

    public function store(StoreDependentRequest $request, Employee $employee): RedirectResponse
    {
        $this->dependentService->create($employee, $request->validated());

        return redirect()
            ->route('employees.show', $employee)
            ->with('status', 'وابستهٔ تحت تکفل ثبت شد.');
    }

    public function update(UpdateDependentRequest $request, Employee $employee, Dependent $dependent): RedirectResponse
    {
        abort_unless($dependent->employee_id === $employee->id, 404);
        $this->authorize('update', $dependent);

        $this->dependentService->update($dependent, $request->validated());

        return redirect()
            ->route('employees.show', $employee)
            ->with('status', 'وابستهٔ تحت تکفل به‌روزرسانی شد.');
    }

    public function destroy(Employee $employee, Dependent $dependent): RedirectResponse
    {
        abort_unless($dependent->employee_id === $employee->id, 404);
        $this->authorize('delete', $dependent);

        $this->dependentService->delete($dependent);

        return redirect()
            ->route('employees.show', $employee)
            ->with('status', 'وابستهٔ تحت تکفل حذف شد.');
    }
}
