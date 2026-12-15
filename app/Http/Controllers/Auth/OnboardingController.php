<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\OnboardingRequest;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Company;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function create(): View
    {
        return view('onboarding');
    }

    public function store(OnboardingRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request): void {
            $company = Company::query()->create([
                'name' => $data['company_name'],
                'national_id' => $data['national_id'],
                'registration_no' => $data['registration_no'],
                'timezone' => 'Asia/Tehran',
                'status' => 'active',
            ]);

            $branch = Branch::query()->create([
                'company_id' => $company->id,
                'name' => 'دفتر مرکزی',
                'code' => 'HQ',
            ]);

            $owner = User::query()->create([
                'company_id' => $company->id,
                'name' => $data['name'],
                'email' => Str::lower(trim($data['email'])),
                'password' => $data['password'],
                'status' => 'active',
                'last_login_at' => now(),
            ]);

            $owner->assignRole('owner');

            Auth::login($owner);
            $request->session()->regenerate();

            AuditLog::record(
                action: 'company.onboarded',
                entityType: Company::class,
                entityId: $company->id,
                companyId: $company->id,
                after: [
                    'name' => $company->name,
                    'national_id' => $company->national_id,
                    'registration_no' => $company->registration_no,
                    'owner_user_id' => $owner->id,
                    'default_branch' => $branch->only(['name', 'code']),
                ],
            );
        });

        return redirect()
            ->route('dashboard')
            ->with('status', 'شرکت ایجاد شد و شما به‌عنوان مالک وارد شدید.');
    }
}
