<?php

namespace App\Http\Controllers\Payroll;

use App\Exceptions\Payroll\InvalidPayrollTransition;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payroll\PreflightAckRequest;
use App\Http\Requests\Payroll\StorePayrollRunRequest;
use App\Http\Requests\Payroll\TransitionPayrollRunRequest;
use App\Models\Company;
use App\Models\PayPeriod;
use App\Models\PayrollBasisConfirmation;
use App\Models\PayrollPreflightIssue;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\Payroll\BasisService;
use App\Services\Payroll\PayrollRunService;
use App\Services\Payroll\PreflightService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class PayrollRunController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const STATUS_LABELS = [
        'draft' => 'پیش‌نویس',
        'preflight_failed' => 'پیش‌بررسی‌ناموفق',
        'calculated' => 'محاسبه‌شده',
        'reviewed' => 'بازبینی‌شده',
        'approved' => 'تأییدشده',
        'locked' => 'قفل‌شده',
        'void' => 'باطل‌شده',
    ];

    /**
     * @var array<string, string>
     */
    private const STATUS_CLASSES = [
        'draft' => 'neutral',
        'preflight_failed' => 'danger',
        'calculated' => 'info',
        'reviewed' => 'warning',
        'approved' => 'success',
        'locked' => 'success',
        'void' => 'neutral',
    ];

    /**
     * @var array<string, string>
     */
    private const CATEGORY_LABELS = [
        'earning' => 'درآمد',
        'deduction' => 'کسور',
        'statutory' => 'قانونی',
        'employer_statutory' => 'قانونی کارفرما',
        'employer_cost' => 'هزینهٔ کارفرما',
    ];

    public function __construct(
        private readonly PayrollRunService $runs,
        private readonly PreflightService $preflight,
        private readonly BasisService $basis,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', PayrollRun::class);

        $user = $request->user();
        abort_if($user === null || $user->company_id === null, 403);

        $companyId = (int) $user->company_id;

        $runs = PayrollRun::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->with(['payPeriod', 'items'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $periods = PayPeriod::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('status', 'closed')
            ->whereNotIn('id', function ($query) use ($companyId): void {
                $query->select('pay_period_id')
                    ->from('payroll_runs')
                    ->where('company_id', $companyId)
                    ->whereIn('status', PayrollRun::ACTIVE_STATUSES)
                    ->whereNull('superseded_by_run_id');
            })
            ->orderByDesc('start_date')
            ->orderByDesc('id')
            ->get();

        return view('payroll.index', [
            'runs' => $runs,
            'periods' => $periods,
            'statusLabels' => self::STATUS_LABELS,
            'statusClasses' => self::STATUS_CLASSES,
            'canManage' => $user->can('payroll.manage'),
            'canAttendance' => $user->can('attendance.view'),
        ]);
    }

    public function store(StorePayrollRunRequest $request): RedirectResponse
    {
        $user = $request->user();
        abort_if($user === null || $user->company_id === null, 403);

        $company = Company::query()->whereKey($user->company_id)->first();
        abort_if($company === null, 403);

        $data = $request->validated();

        try {
            $period = PayPeriod::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->find($data['pay_period_id']);
            abort_if($period === null, 404);

            $supersedes = null;

            if (($data['supersedes_run_id'] ?? null) !== null) {
                $supersedes = PayrollRun::withoutGlobalScopes()
                    ->where('company_id', $company->id)
                    ->find($data['supersedes_run_id']);
                abort_if($supersedes === null, 404);
            }

            $run = $this->runs->create($company, $period, $user, $supersedes);
        } catch (AuthorizationException) {
            abort(403);
        } catch (ValidationException $exception) {
            return $this->validationFailure($exception, $request);
        }

        return redirect()
            ->route('payroll.runs.show', $run)
            ->with('status', 'پیش‌نویس دورهٔ حقوق ایجاد شد.');
    }

    public function show(PayrollRun $run): View
    {
        Gate::authorize('view', $run);

        $user = request()->user();
        abort_if($user === null, 403);

        $this->loadRunDetail($run);

        $readErrors = [];
        $company = Company::query()->whereKey($run->company_id)->first();
        $period = $run->payPeriod;
        $pack = $run->rulePack;

        if ($company === null || $period === null) {
            $readErrors[] = 'اطلاعات این دورهٔ حقوق در دسترس نیست.';
        }

        if ($pack === null) {
            $readErrors[] = 'بستهٔ قواعد مؤثر برای این دوره یافت نشد یا نامعین است.';
        }

        $basis = $this->resolveBasis($company, $period, $readErrors);
        $issues = $this->loadIssues($run, $readErrors);
        $items = $run->items;

        $totals = [
            'gross_rial' => (int) $items->sum('gross_rial'),
            'deduction_rial' => (int) $items->sum('deduction_rial'),
            'statutory_rial' => (int) $items->sum(
                static fn ($item): int => (int) data_get($item->snapshot, 'totals.statutory_rial', 0),
            ),
            'net_rial' => (int) $items->sum('net_rial'),
            'employer_cost_rial' => (int) $items->sum('employer_cost_rial'),
        ];

        return view('payroll.show', [
            'run' => $run,
            'items' => $items,
            'totals' => $totals,
            'pack' => $pack,
            'basis' => $basis,
            'unresolvedIssues' => $issues->whereNull('resolved_at')->values(),
            'resolvedIssues' => $issues->whereNotNull('resolved_at')->values(),
            'readErrors' => $readErrors,
            'statusLabels' => self::STATUS_LABELS,
            'statusClasses' => self::STATUS_CLASSES,
            'categoryLabels' => self::CATEGORY_LABELS,
            'canManage' => $user->can('calculate', $run),
            'canApprove' => $user->can('approve', $run),
            'canSupersede' => $user->can('supersede', $run),
        ]);
    }

    public function calculate(TransitionPayrollRunRequest $request, PayrollRun $run): RedirectResponse
    {
        Gate::authorize('calculate', $run);

        return $this->executeTransition(
            $request,
            $run,
            fn (User $user) => $this->runs->calculate($run, $user, $this->expectedVersion($request)),
            'دورهٔ حقوق محاسبه شد.',
        );
    }

    public function review(TransitionPayrollRunRequest $request, PayrollRun $run): RedirectResponse
    {
        Gate::authorize('review', $run);

        return $this->executeTransition(
            $request,
            $run,
            fn (User $user) => $this->runs->review($run, $user, $this->expectedVersion($request)),
            'دورهٔ حقوق بازبینی شد.',
        );
    }

    public function approve(TransitionPayrollRunRequest $request, PayrollRun $run): RedirectResponse
    {
        Gate::authorize('approve', $run);

        return $this->executeTransition(
            $request,
            $run,
            fn (User $user) => $this->runs->approve($run, $user, $this->expectedVersion($request)),
            'دورهٔ حقوق تأیید شد.',
        );
    }

    public function lock(TransitionPayrollRunRequest $request, PayrollRun $run): RedirectResponse
    {
        Gate::authorize('lock', $run);

        return $this->executeTransition(
            $request,
            $run,
            fn (User $user) => $this->runs->lock($run, $user, $this->expectedVersion($request)),
            'دورهٔ حقوق قفل شد.',
        );
    }

    public function void(TransitionPayrollRunRequest $request, PayrollRun $run): RedirectResponse
    {
        Gate::authorize('void', $run);

        $reason = (string) ($request->validated('reason') ?? '');

        return $this->executeTransition(
            $request,
            $run,
            fn (User $user) => $this->runs->void($run, $reason, $user, $this->expectedVersion($request)),
            'دورهٔ حقوق ابطال شد.',
        );
    }

    public function supersede(TransitionPayrollRunRequest $request, PayrollRun $run): RedirectResponse
    {
        Gate::authorize('supersede', $run);

        return $this->executeTransition(
            $request,
            $run,
            fn (User $user) => $this->runs->supersede($run, $user),
            'نسخهٔ جایگزین دورهٔ حقوق ایجاد شد.',
        );
    }

    public function acknowledgeWarning(
        PreflightAckRequest $request,
        PayrollRun $run,
        PayrollPreflightIssue $issue,
    ): RedirectResponse {
        Gate::authorize('acknowledgeWarning', $run);
        abort_unless((int) $issue->payroll_run_id === (int) $run->id, 404);

        $user = $request->user();
        abort_if($user === null, 403);

        try {
            $this->preflight->acknowledgeWarning(
                $issue,
                $user,
                (string) $request->validated('reason'),
            );
        } catch (AuthorizationException) {
            abort(403);
        } catch (ValidationException $exception) {
            return $this->validationFailure($exception, $request);
        }

        return redirect()->back()->with('status', 'هشدار پیش‌بررسی تأیید شد.');
    }

    private function loadRunDetail(PayrollRun $run): void
    {
        $run->load([
            'payPeriod',
            'rulePack',
            'items' => static fn ($query) => $query
                ->orderBy('employee_id')
                ->orderBy('id')
                ->with([
                    'employee:id,employee_no',
                    'lines' => static fn ($lines) => $lines->orderBy('sort_order')->orderBy('id'),
                ]),
            'supersededBy:id,run_no,pay_period_id,status',
        ]);
    }

    /**
     * @param  list<string>  $readErrors
     */
    private function resolveBasis(
        ?Company $company,
        ?PayPeriod $period,
        array &$readErrors,
    ): ?PayrollBasisConfirmation {
        if ($company === null || $period === null) {
            return null;
        }

        $basisReadFailed = false;

        try {
            $basis = $this->basis->current($company, $period);
        } catch (Throwable) {
            $basis = null;
            $basisReadFailed = true;
            $readErrors[] = 'خواندن مبنای قانونی دورهٔ حقوق ممکن نیست.';
        }

        if ($basis === null && ! $basisReadFailed) {
            $readErrors[] = 'مبناهای قانونی این دوره برای همین دوره تأیید نشده‌اند.';
        }

        return $basis;
    }

    /**
     * @param  list<string>  $readErrors
     * @return Collection<int, PayrollPreflightIssue>
     */
    private function loadIssues(PayrollRun $run, array &$readErrors): Collection
    {
        try {
            $issues = $run->preflightIssues()
                ->orderByRaw("CASE WHEN severity = 'error' THEN 0 ELSE 1 END")
                ->orderBy('code')
                ->orderBy('id')
                ->get();
        } catch (Throwable) {
            $readErrors[] = 'خواندن پیش‌بررسی دورهٔ حقوق ممکن نیست.';

            return collect();
        }

        foreach ($issues as $issue) {
            $issue->setAttribute('entity_label', PayrollPreflightIssue::entityLabel($issue->entity_type));
        }

        return $issues;
    }

    private function expectedVersion(TransitionPayrollRunRequest $request): ?int
    {
        $validated = $request->validated();
        $value = $validated['expected_version'] ?? null;

        return $value === null || $value === '' ? null : (int) $value;
    }

    private function executeTransition(
        Request $request,
        PayrollRun $run,
        callable $callback,
        string $successMessage,
    ): RedirectResponse {
        $user = $request->user();
        abort_if($user === null, 403);

        try {
            $callback($user);
        } catch (AuthorizationException) {
            abort(403);
        } catch (ValidationException $exception) {
            return $this->validationFailure($exception, $request);
        } catch (InvalidPayrollTransition $exception) {
            return $this->transitionFailure($exception, $request);
        }

        return redirect()
            ->route('payroll.runs.show', $run)
            ->with('status', $successMessage);
    }

    private function validationFailure(ValidationException $exception, Request $request): RedirectResponse
    {
        if ($request->expectsJson()) {
            throw $exception;
        }

        return redirect()->back()->withInput()->withErrors($exception->errors());
    }

    private function transitionFailure(InvalidPayrollTransition $exception, Request $request): RedirectResponse
    {
        $validation = ValidationException::withMessages(['status' => $exception->getMessage()]);

        if ($request->expectsJson()) {
            throw $validation;
        }

        return redirect()->back()->withInput()->withErrors($validation->errors());
    }
}
