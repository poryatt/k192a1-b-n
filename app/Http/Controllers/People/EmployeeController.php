<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Http\Requests\People\StoreEmployeeRequest;
use App\Http\Requests\People\UpdateEmployeeRequest;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Services\People\EmployeeService;
use App\Support\Jalali;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(private readonly EmployeeService $employeeService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Employee::class);

        $term = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $employees = Employee::query()
            ->with(['branch', 'department', 'position'])
            ->search($term)
            ->withStatus($status)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        return view('employees.index', [
            'employees' => $employees,
            'term' => $term,
            'status' => $status,
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Employee::class);

        return view('employees.form', [
            'employee' => new Employee,
            'branches' => Branch::orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'positions' => Position::orderBy('title')->get(),
        ]);
    }

    public function store(StoreEmployeeRequest $request): RedirectResponse
    {
        $employee = $this->employeeService->create($request->user()->company_id, $request->validated());

        return redirect()
            ->route('employees.show', $employee)
            ->with('status', 'پروندهٔ کارمند ثبت شد.');
    }

    public function show(Employee $employee): View
    {
        $this->authorize('view', $employee);

        $employee->load([
            'branch',
            'department',
            'position',
            'dependents' => fn ($query) => $query->orderBy('name'),
            'documents' => fn ($query) => $query->with('uploader')->orderByDesc('created_at'),
            'contracts' => fn ($query) => $query
                ->with('salaryChanges')
                ->orderByDesc('start_date'),
        ]);

        return view('employees.show', [
            'employee' => $employee,
            'hireDateJalali' => Jalali::date($employee->hire_date),
            'birthDateJalali' => Jalali::date($employee->birth_date),
            'terminationDateJalali' => Jalali::date($employee->termination_date),
        ]);
    }

    public function edit(Employee $employee): View
    {
        $this->authorize('update', $employee);

        return view('employees.form', [
            'employee' => $employee,
            'branches' => Branch::orderBy('name')->get(),
            'departments' => Department::orderBy('name')->get(),
            'positions' => Position::orderBy('title')->get(),
        ]);
    }

    public function update(UpdateEmployeeRequest $request, Employee $employee): RedirectResponse
    {
        $this->employeeService->update($employee, $request->validated());

        return redirect()
            ->route('employees.show', $employee)
            ->with('status', 'تغییرات پروندهٔ کارمند ذخیره شد.');
    }
}
