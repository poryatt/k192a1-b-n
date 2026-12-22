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
use App\Support\Digits;
use App\Support\Jalali;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function __construct(private readonly EmployeeService $employeeService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Employee::class);

        $criteria = $request->session()->get('employees.search');
        $criteria = is_array($criteria) ? $criteria : [];

        if (! $request->query->has('f') && ! $request->query->has('page')) {
            $request->session()->forget('employees.search');
            $criteria = [];
        }

        $term = is_string($criteria['term'] ?? null) ? $criteria['term'] : '';
        $nationalIdHash = is_string($criteria['national_id_hash'] ?? null) ? $criteria['national_id_hash'] : '';
        $status = is_string($criteria['status'] ?? null) ? $criteria['status'] : '';

        if (! in_array($status, ['active', 'suspended', 'terminated'], true)) {
            $status = '';
        }

        $hasFilters = $term !== '' || $nationalIdHash !== '' || $status !== '';

        $employees = Employee::query()
            ->with(['branch', 'department', 'position'])
            ->when($term !== '', fn ($query) => $query->search($term))
            ->when($nationalIdHash !== '', fn ($query) => $query->where('national_id_hash', $nationalIdHash))
            ->withStatus($status)
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(15);

        // Pagination links may carry the canonical filter flag only; never echo
        // arbitrary query parameters (e.g. a raw national ID passed as ?q=) into list HTML.
        $request->query->replace($request->query->has('f') ? ['f' => '1'] : []);

        $employees = $employees->withQueryString();

        return view('employees.index', [
            'employees' => $employees,
            'status' => $status,
            'hasFilters' => $hasFilters,
        ]);
    }

    public function search(Request $request): RedirectResponse
    {
        $this->authorize('viewAny', Employee::class);

        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:150'],
            'status' => ['nullable', Rule::in(['active', 'suspended', 'terminated'])],
        ]);

        if ($request->boolean('clear')) {
            $request->session()->forget('employees.search');

            return redirect()->route('employees.index', ['f' => 1]);
        }

        $rawQuery = trim((string) ($validated['q'] ?? ''));
        $compact = Digits::compact($rawQuery);
        $isNationalId = preg_match('/^\d{10}$/', $compact) === 1;

        $request->session()->put('employees.search', [
            'term' => $isNationalId ? '' : $rawQuery,
            'national_id_hash' => $isNationalId ? Employee::hashNationalId($compact) : '',
            'status' => (string) ($validated['status'] ?? ''),
        ]);

        return redirect()->route('employees.index', ['f' => 1]);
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
