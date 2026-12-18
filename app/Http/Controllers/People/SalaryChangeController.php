<?php

namespace App\Http\Controllers\People;

use App\Http\Controllers\Controller;
use App\Http\Requests\People\StoreSalaryChangeRequest;
use App\Models\Contract;
use App\Services\People\ContractService;
use Illuminate\Http\RedirectResponse;

class SalaryChangeController extends Controller
{
    public function store(
        StoreSalaryChangeRequest $request,
        Contract $contract,
        ContractService $service,
    ): RedirectResponse {
        $service->recordSalaryChange($contract, $request->validated(), $request->user());

        return redirect()
            ->route('contracts.show', $contract)
            ->with('status', 'تغییر مزد با ثبت تأییدکننده ذخیره شد.');
    }
}
