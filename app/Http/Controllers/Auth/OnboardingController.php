<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\OnboardingRequest;
use App\Services\Organization\OrganizationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function __construct(private readonly OrganizationService $organizationService) {}

    public function create(): View
    {
        return view('onboarding');
    }

    public function store(OnboardingRequest $request): RedirectResponse
    {
        $result = $this->organizationService->onboardCompany($request->validated());

        Auth::login($result['owner']);
        $request->session()->regenerate();

        return redirect()
            ->route('dashboard')
            ->with('status', 'شرکت ایجاد شد و شما به‌عنوان مالک وارد شدید.');
    }
}
