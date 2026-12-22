<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Http\Requests\People\StoreContractAllowanceRequest;
use App\Http\Requests\People\StoreContractRequest;
use App\Http\Requests\People\UpdateContractRequest;
use App\Models\AllowanceType;
use App\Models\Contract;
use App\Models\ContractAllowance;
use App\Models\Employee;
use App\Services\People\CompensationResolver;
use App\Services\People\ContractService;
use App\Support\Jalali;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class ContractController extends Controller
{
    public function create(Employee $employee): View
    {
        $this->authorize('create', Contract::class);

        return view('contracts.form', [
            'contract' => new Contract,
            'employee' => $employee,
        ]);
    }

    public function store(
        StoreContractRequest $request,
        Employee $employee,
        ContractService $service,
    ): RedirectResponse {
        $contract = $service->create($employee, $request->validated());

        return redirect()
            ->route('contracts.show', $contract)
            ->with('status', 'قرارداد ثبت شد.');
    }

    public function show(Contract $contract, CompensationResolver $resolver): View
    {
        $this->authorize('view', $contract);

        $contract->load([
            'employee',
            'allowances.allowanceType',
            'salaryChanges.approver',
        ]);

        $allowanceTypes = AllowanceType::query()
            ->orderBy('name')
            ->orderByDesc('effective_from')
            ->get();

        $user = auth()->user();
        $canManageAllowances = $user !== null
            && (int) $user->company_id === (int) $contract->company_id
            && $user->can('allowances.manage');

        return view('contracts.show', [
            'contract' => $contract,
            'allowanceTypes' => $allowanceTypes,
            'currentBase' => $resolver->resolve($contract)['base_salary_rial'],
            'canApprove' => $user !== null && $user->can('recordSalaryChange', $contract),
            'canManageAllowances' => $canManageAllowances,
            'startDateJalali' => Jalali::date($contract->start_date),
            'endDateJalali' => Jalali::date($contract->end_date),
            'signedAtJalali' => Jalali::date($contract->signed_at),
        ]);
    }

    public function edit(Contract $contract): View
    {
        $this->authorize('update', $contract);

        return view('contracts.form', [
            'contract' => $contract,
            'employee' => $contract->employee,
        ]);
    }

    public function update(
        UpdateContractRequest $request,
        Contract $contract,
        ContractService $service,
    ): RedirectResponse {
        $service->update($contract, $request->validated());

        return redirect()
            ->route('contracts.show', $contract)
            ->with('status', 'قرارداد به‌روزرسانی شد.');
    }

    public function storeAllowance(
        StoreContractAllowanceRequest $request,
        Contract $contract,
        ContractService $service,
    ): RedirectResponse {
        $service->addAllowance($contract, $request->validated());

        return redirect()
            ->route('contracts.show', $contract)
            ->with('status', 'مقدار مزایا ثبت شد.');
    }

    public function updateAllowance(
        StoreContractAllowanceRequest $request,
        Contract $contract,
        ContractAllowance $allowance,
        ContractService $service,
    ): RedirectResponse {
        abort_unless($allowance->contract_id === $contract->id, 404);

        $service->updateAllowance($contract, $allowance, $request->validated());

        return redirect()
            ->route('contracts.show', $contract)
            ->with('status', 'مقدار مزایا به‌روزرسانی شد.');
    }
}
