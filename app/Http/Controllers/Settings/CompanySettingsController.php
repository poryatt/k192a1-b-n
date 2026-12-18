<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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

    public function update(Request $request): RedirectResponse
    {
        $company = $request->user()->company;
        abort_if($company === null, 403);
        $this->authorize('update', $company);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'],
            'national_id' => [
                'required', 'string', 'max:20',
                Rule::unique('companies', 'national_id')->ignore($company->id),
            ],
            'registration_no' => [
                'nullable', 'string', 'max:30',
                Rule::unique('companies', 'registration_no')->ignore($company->id),
            ],
            'insurance_no' => ['nullable', 'string', 'max:30'],
            'tax_no' => ['nullable', 'string', 'max:30'],
        ]);

        $before = $company->only(array_keys($data));
        $company->update($data);
        AuditLog::record('company.updated', $company::class, $company->id, $company->id, $before, $company->only(array_keys($data)));

        return back()->with('status', 'اطلاعات شرکت ذخیره شد.');
    }
}
