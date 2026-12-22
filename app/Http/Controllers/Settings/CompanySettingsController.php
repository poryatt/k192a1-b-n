<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\UpdateCompanyRequest;
use App\Services\Organization\OrganizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanySettingsController extends Controller
{
    public function __construct(private readonly OrganizationService $organizationService) {}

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

        $this->organizationService->updateCompany($company->id, $company, $request->validated());

        return back()->with('status', 'اطلاعات شرکت ذخیره شد.');
    }
}
