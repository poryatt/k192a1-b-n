<?php

namespace App\Http\Controllers\Payroll;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\PayrollRun;
use App\Models\PayslipSnapshot;
use App\Models\User;
use App\Services\Payroll\PayslipService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PayslipController extends Controller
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

    public function __construct(private readonly PayslipService $payslips) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', PayslipSnapshot::class);

        $filters = $request->validate([
            'run' => ['nullable', 'integer', 'min:1'],
            'page' => ['nullable', 'integer', 'min:1'],
        ], [
            'run.integer' => 'شناسهٔ دورهٔ حقوق معتبر نیست.',
            'run.min' => 'شناسهٔ دورهٔ حقوق باید دست‌کم ۱ باشد.',
            'page.integer' => 'شمارهٔ صفحه معتبر نیست.',
            'page.min' => 'شمارهٔ صفحه باید دست‌کم ۱ باشد.',
        ]);

        $companyId = (int) $request->user()->company_id;
        $selected = isset($filters['run']) ? $this->findRun($companyId, (int) $filters['run']) : null;

        return view('payslips.index', [
            'runs' => $this->printableRuns($companyId),
            'counts' => $this->snapshotCounts($companyId),
            'selected' => $selected,
            'statusLabels' => self::STATUS_LABELS,
            ...$this->selectedPage($selected, (int) ($filters['page'] ?? 1)),
        ]);
    }

    public function generate(Request $request, PayrollRun $run): RedirectResponse
    {
        Gate::authorize('generate', [PayslipSnapshot::class, $run]);

        $user = $this->actor($request);
        $company = Company::query()->findOrFail($user->company_id);

        try {
            $this->payslips->generate($company, $run, $user);
        } catch (AuthorizationException) {
            abort(403);
        } catch (ValidationException $exception) {
            return $this->failure($exception, $request);
        }

        return redirect()
            ->route('payslips.index', ['run' => $run->id])
            ->with('status', 'فیش‌های حقوق تولید شد.');
    }

    public function printSingle(Request $request, PayslipSnapshot $payslip): View|RedirectResponse
    {
        Gate::authorize('print', $payslip);

        try {
            $data = $this->payslips->printData($payslip, $this->actor($request));
        } catch (AuthorizationException) {
            abort(403);
        } catch (ValidationException $exception) {
            return $this->failure($exception, $request);
        }

        return view('payslips.print', [
            'slips' => [['data' => $data['snapshot'], 'checksum' => $data['checksum']]],
            'batch' => null,
        ]);
    }

    public function printBatch(Request $request, PayrollRun $run): View|RedirectResponse
    {
        Gate::authorize('printBatch', [PayslipSnapshot::class, $run]);

        $filters = $request->validate(['page' => ['nullable', 'integer', 'min:1']], [
            'page.integer' => 'شمارهٔ صفحه معتبر نیست.',
            'page.min' => 'شمارهٔ صفحه باید دست‌کم ۱ باشد.',
        ]);

        try {
            $batch = $this->payslips->batchData($run, $this->actor($request), (int) ($filters['page'] ?? 1));
        } catch (AuthorizationException) {
            abort(403);
        } catch (ValidationException $exception) {
            return $this->failure($exception, $request);
        }

        return view('payslips.print', [
            'slips' => $batch['snapshots']
                ->map(static fn (PayslipSnapshot $s): array => ['data' => $s->snapshot_json, 'checksum' => $s->checksum])
                ->all(),
            'batch' => ['page' => $batch['page'], 'last_page' => $batch['last_page']],
        ]);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_if($user === null || $user->company_id === null, 403);

        return $user;
    }

    private function findRun(int $companyId, int $runId): PayrollRun
    {
        return PayrollRun::query()
            ->where('company_id', $companyId)
            ->with('payPeriod')
            ->findOrFail($runId);
    }

    private function printableRuns(int $companyId)
    {
        return PayrollRun::query()
            ->where('company_id', $companyId)
            ->whereIn('status', ['approved', 'locked'])
            ->with('payPeriod')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();
    }

    /**
     * @return array<int, int> snapshot count keyed by run id
     */
    private function snapshotCounts(int $companyId): array
    {
        return PayslipSnapshot::query()
            ->where('company_id', $companyId)
            ->selectRaw('payroll_run_id, count(*) as aggregate')
            ->groupBy('payroll_run_id')
            ->pluck('aggregate', 'payroll_run_id')
            ->map(static fn ($count): int => (int) $count)
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function selectedPage(?PayrollRun $run, int $page): array
    {
        $all = $run === null ? collect() : $this->payslips->snapshotsForRun($run);
        $lastPage = max(1, (int) ceil($all->count() / PayslipService::BATCH_PER_PAGE));
        $page = min($page, $lastPage);

        return [
            'snapshots' => $all->forPage($page, PayslipService::BATCH_PER_PAGE),
            'page' => $page,
            'lastPage' => $lastPage,
        ];
    }

    private function failure(ValidationException $exception, Request $request): RedirectResponse
    {
        if ($request->expectsJson()) {
            throw $exception;
        }

        return redirect()->route('payslips.index')->withErrors($exception->errors());
    }
}
