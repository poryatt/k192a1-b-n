<?php

namespace App\Http\Controllers\Payroll;

use App\Exceptions\Rules\AmbiguousRulePack;
use App\Exceptions\Rules\MissingRulePack;
use App\Exceptions\Rules\MissingRuleValue;
use App\Exceptions\Rules\SyntheticRulePackNotAllowed;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\ConfirmBasisRequest;
use App\Models\Company;
use App\Models\PayPeriod;
use App\Models\PayrollBasisConfirmation;
use App\Models\PayrollPreflightIssue;
use App\Services\Payroll\BasisService;
use App\Services\Payroll\PreflightService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReadinessController extends Controller
{
    public function __construct(
        private readonly BasisService $basisService,
        private readonly PreflightService $preflightService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        abort_unless($user !== null && $user->can('payroll.view') && $user->company_id !== null, 403);

        $company = Company::query()->whereKey($user->company_id)->first();
        abort_if($company === null, 403);

        $periods = PayPeriod::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $periodIds = $periods->getCollection()->pluck('id')->map(static fn ($id): int => (int) $id)->all();

        $confirmations = PayrollBasisConfirmation::withoutGlobalScopes()
            ->where('company_id', $company->id)
            ->whereIn('pay_period_id', $periodIds === [] ? [0] : $periodIds)
            ->where('status', PayrollBasisConfirmation::STATUS_CONFIRMED)
            ->orderByDesc('confirmed_at')
            ->orderByDesc('id')
            ->get()
            ->unique('pay_period_id')
            ->keyBy('pay_period_id');

        return view('payroll.readiness', [
            'period' => null,
            'periods' => $periods,
            'confirmations' => $confirmations,
            'canManage' => $user->can('payroll.manage'),
            'canViewAttendance' => $user->can('attendance.view'),
        ]);
    }

    public function show(Request $request, PayPeriod $period): View
    {
        $user = $request->user();
        abort_unless($user !== null && $user->can('payroll.view') && $user->company_id !== null, 403);

        $company = Company::query()->whereKey($user->company_id)->first();
        abort_if($company === null || (int) $period->company_id !== (int) $company->id, 404);

        $options = [];
        $packError = null;

        try {
            $options = $this->basisService->options($company, $period);
        } catch (ValidationException $exception) {
            $packError = collect($exception->errors())->flatten()->first() ?: $exception->getMessage();
        } catch (MissingRulePack|AmbiguousRulePack|SyntheticRulePackNotAllowed|MissingRuleValue $exception) {
            $packError = $exception->getMessage();
        }

        $issues = array_map(
            static fn (array $issue): array => $issue + [
                'entity_label' => PayrollPreflightIssue::entityLabel($issue['entity_type']),
            ],
            $this->preflightService->check($company, $period),
        );

        $issueCounts = ['error' => 0, 'warning' => 0];

        foreach ($issues as $issue) {
            $issueCounts[$issue['severity']] = ($issueCounts[$issue['severity']] ?? 0) + 1;
        }

        return view('payroll.readiness', [
            'period' => $period,
            'options' => $options,
            'packError' => $packError,
            'confirmation' => $this->basisService->current($company, $period),
            'issues' => $issues,
            'issueCounts' => $issueCounts,
            'canManage' => $user->can('payroll.manage'),
            'canViewAttendance' => $user->can('attendance.view'),
        ]);
    }

    public function confirm(ConfirmBasisRequest $request, PayPeriod $period): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null, 403);

        $company = Company::query()->whereKey($period->company_id)->first();
        abort_if($company === null, 404);

        try {
            $this->basisService->confirm($company, $period, $request->validated(), $user);
        } catch (ValidationException $exception) {
            return redirect()->back()->withInput()->withErrors($exception->errors());
        } catch (MissingRulePack|AmbiguousRulePack|SyntheticRulePackNotAllowed|MissingRuleValue $exception) {
            return redirect()->back()->withInput()->withErrors(['basis' => $exception->getMessage()]);
        }

        return redirect()
            ->route('payroll.readiness.show', $period)
            ->with('status', 'مبناهای قانونی دوره ثبت و مهر تأیید شد.');
    }
}
