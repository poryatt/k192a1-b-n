<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateCompanyRequest;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanySettingsController extends Controller
{
    public function edit(Request $request): View
    {
        $company = $request->user()->company;
        abort_if($company === null, 403);
        $this->authorize('update', $company);

        return view('settings.company', ['company' => $company]);
    }

    public function update(UpdateCompanyRequest $request): RedirectResponse
    {
        $company = $request->user()->company;
        abort_if($company === null, 403);

        $data = $request->validated();

        $before = $company->only(array_keys($data));
        $company->update($data);
        AuditLog::record('company.updated', $company::class, $company->id, $company->id, $before, $company->only(array_keys($data)));

        return back()->with('status', 'اطلاعات شرکت ذخیره شد.');
    }
}
