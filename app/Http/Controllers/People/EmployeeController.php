<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Http\Requests\People\StoreEmployeeRequest;
use App\Http\Requests\People\UpdateEmployeeRequest;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Support\Jalali;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('viewAny', Employee::class);

        $term = trim((string) $request->query('q', ''));
        $status = (string) $request->query('status', '');

        $employees = Employee::query()
            ->with(['branch', 'department', 'position'])
            ->when($term !== '', function ($query) use ($term): void {
                $query->where(function ($inner) use ($term): void {
                    $inner->where('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('employee_no', 'like', "%{$term}%");

                    if (preg_match('/^\d{10}$/', $term) === 1) {
                        $inner->orWhere('national_id_hash', Employee::hashNationalId($term));
                    }
                });
            })
            ->when(in_array($status, ['active', 'suspended', 'terminated'], true), function ($query) use ($status): void {
                $query->where('status', $status);
            })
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
        $data = $request->validated();
        $companyId = $request->user()->company_id;

        $employee = DB::transaction(function () use ($data, $companyId): Employee {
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
        $data = $request->validated();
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

        return redirect()
            ->route('employees.show', $employee)
            ->with('status', 'تغییرات پروندهٔ کارمند ذخیره شد.');
    }
}
