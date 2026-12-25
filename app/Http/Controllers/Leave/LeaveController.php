<?php

namespace App\Http\Controllers\Leave;

use App\Http\Controllers\Controller;
use App\Http\Requests\Concerns\NormalizesCanonicalDates;
use App\Http\Requests\Leave\AdjustLeaveBalanceRequest;
use App\Http\Requests\Leave\CancelLeaveEntryRequest;
use App\Http\Requests\Leave\DecideLeaveEntryRequest;
use App\Http\Requests\Leave\StoreLeaveEntryRequest;
use App\Http\Requests\Leave\StoreLeaveTypeRequest;
use App\Http\Requests\Leave\UpdateLeaveEntryRequest;
use App\Models\Company;
use App\Models\Employee;
use App\Models\LeaveEntry;
use App\Models\LeaveType;
use App\Models\User;
use App\Services\Time\LeaveBalanceService;
use App\Services\Time\LeaveWorkflowService;
use App\Support\Jalali;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;

class LeaveController extends Controller
{
    use NormalizesCanonicalDates;

    private const INDEX_PER_PAGE = 15;

    public function __construct(
        private readonly LeaveWorkflowService $workflow,
        private readonly LeaveBalanceService $balanceService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', LeaveEntry::class);

        $companyId = $request->user()->company_id;

        abort_if($companyId === null, 403);

        $employeeId = $request->filled('employee_id')
            ? (int) $request->query('employee_id')
            : null;
        $status = (string) $request->query('status', '');

        if (! in_array($status, LeaveEntry::STATUSES, true)) {
            $status = '';
        }

        $from = self::canonicalDateInput($request->query('from'));
        $to = self::canonicalDateInput($request->query('to'));

        $entries = LeaveEntry::query()
            ->with(['employee', 'leaveType', 'decidedBy'])
            ->when($employeeId !== null, static fn ($query) => $query->where('employee_id', $employeeId))
            ->when($status !== '', static fn ($query) => $query->where('status', $status))
            ->when($from !== null, static fn ($query) => $query->whereDate('ends_on', '>=', $from))
            ->when($to !== null, static fn ($query) => $query->whereDate('starts_on', '<=', $to))
            ->orderByDesc('starts_on')
            ->orderByDesc('id')
            ->paginate(self::INDEX_PER_PAGE)
            ->withQueryString();

        $company = $this->company($request);
        $employees = Employee::query()->orderBy('last_name')->orderBy('first_name')->get();
        $leaveTypes = LeaveType::query()->orderBy('name_fa')->orderBy('id')->get();

        return view('leave.index', [
            'entries' => $entries,
            'employees' => $employees,
            'leaveTypes' => $leaveTypes,
            'activeTypes' => $leaveTypes->where('is_active', true)->values(),
            'balances' => $this->balanceRows($company, $request->user(), $employees, $leaveTypes),
            'canManageBalances' => $request->user()->can('leave.balances.manage'),
            'currentJalaliYear' => substr((string) Jalali::date(CarbonImmutable::now($company->timezone)), 0, 4),
            'timezone' => $company->timezone,
            'filters' => [
                'employee_id' => $employeeId,
                'status' => $status,
                'from' => (string) $request->query('from', ''),
                'to' => (string) $request->query('to', ''),
            ],
            'canManage' => $request->user()->can('create', LeaveEntry::class),
            'canApprove' => $request->user()->can('leave.approve'),
        ]);
    }

    public function storeType(StoreLeaveTypeRequest $request): RedirectResponse
    {
        $company = $this->company($request);

        $type = $this->workflow->createType($company, $request->validated(), $request->user());

        return redirect()
            ->route('leave.index')
            ->with('status', "نوع مرخصی «{$type->name_fa}» ثبت شد.");
    }

    public function storeEntry(StoreLeaveEntryRequest $request): RedirectResponse
    {
        $company = $this->company($request);

        $entry = $this->workflow->createEntry($company, $request->validated(), $request->user());

        return redirect()
            ->route('leave.index')
            ->with('status', $entry->status === LeaveEntry::APPROVED
                ? "درخواست مرخصی برای «{$entry->employee->full_name}» ثبت و تأیید شد."
                : "درخواست مرخصی برای «{$entry->employee->full_name}» ثبت شد و در انتظار تأیید است.");
    }

    public function editEntry(Request $request, LeaveEntry $leaveEntry): View|RedirectResponse
    {
        $this->authorize('update', $leaveEntry);

        if ($leaveEntry->status !== LeaveEntry::PENDING) {
            return redirect()
                ->route('leave.index')
                ->withErrors(['status' => 'فقط درخواست‌های مرخصی در انتظار تأیید قابل ویرایش هستند.']);
        }

        return view('leave.edit', [
            'entry' => $leaveEntry->load(['employee', 'leaveType']),
            'leaveTypes' => LeaveType::query()
                ->where('is_active', true)
                ->orderBy('name_fa')
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function updateEntry(UpdateLeaveEntryRequest $request, LeaveEntry $leaveEntry): RedirectResponse
    {
        $entry = $this->workflow->updateEntry($leaveEntry, $request->validated(), $request->user());

        return redirect()
            ->route('leave.index')
            ->with('status', "درخواست مرخصی «{$entry->employee->full_name}» ویرایش شد.");
    }

    public function approve(DecideLeaveEntryRequest $request, LeaveEntry $leaveEntry): RedirectResponse
    {
        $this->authorize('approve', $leaveEntry);

        $entry = $this->workflow->decide($leaveEntry, 'approve', $request->user(), $request->validated()['reason'] ?? null);

        return redirect()
            ->route('leave.index')
            ->with('status', "درخواست مرخصی «{$entry->employee->full_name}» تأیید شد.");
    }

    public function reject(DecideLeaveEntryRequest $request, LeaveEntry $leaveEntry): RedirectResponse
    {
        $this->authorize('reject', $leaveEntry);

        $entry = $this->workflow->decide($leaveEntry, 'reject', $request->user(), $request->validated()['reason'] ?? null);

        return redirect()
            ->route('leave.index')
            ->with('status', "درخواست مرخصی «{$entry->employee->full_name}» رد شد.");
    }

    public function cancel(CancelLeaveEntryRequest $request, LeaveEntry $leaveEntry): RedirectResponse
    {
        $data = $request->validated();

        $entry = $this->workflow->cancel($leaveEntry, $request->user(), $data['reason'] ?? null);

        return redirect()
            ->route('leave.index')
            ->with('status', "درخواست مرخصی «{$entry->employee->full_name}» لغو شد.");
    }

    public function toggleType(Request $request, LeaveType $leaveType): RedirectResponse
    {
        abort_unless($request->user()->can('leave.manage'), 403, 'اجازهٔ مدیریت انواع مرخصی را ندارید.');

        $data = $request->validate(
            ['active' => ['required', 'boolean']],
            ['active.*' => 'وضعیت فعال بودن نوع مرخصی نامعتبر است.'],
        );

        $type = $this->workflow->toggleType($leaveType, $request->user(), (bool) $data['active']);

        return redirect()
            ->route('leave.index')
            ->with('status', $type->is_active
                ? "نوع مرخصی «{$type->name_fa}» فعال شد."
                : "نوع مرخصی «{$type->name_fa}» غیرفعال شد.");
    }

    public function accrueBalances(Request $request): RedirectResponse
    {
        abort_unless($request->user()->can('leave.balances.manage'), 403, 'اجازهٔ مدیریت ماندهٔ مرخصی را ندارید.');

        $request->merge(['jalali_year' => Jalali::toLatinDigits((string) $request->input('jalali_year'))]);
        $data = $request->validate(
            ['jalali_year' => ['required', 'integer', 'min:1300', 'max:1500']],
            [
                'jalali_year.required' => 'سال شمسی الزامی است.',
                'jalali_year.*' => 'سال شمسی معتبر نیست.',
            ],
        );

        $result = $this->balanceService->accrueAnnual($this->company($request), (int) $data['jalali_year'], $request->user());

        if (isset($result['reason'])) {
            return redirect()
                ->route('leave.index')
                ->withErrors(['rule_pack' => 'بستهٔ قواعد تأییدشدهٔ مرخصی موجود نیست؛ مانده‌ای ثبت نشد.']);
        }

        return redirect()->route('leave.index')->with('status', 'ماندهٔ سالانهٔ مرخصی ثبت شد.');
    }

    public function adjustBalance(AdjustLeaveBalanceRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $this->balanceService->adjust(
            $this->company($request),
            Employee::query()->findOrFail($data['employee_id']),
            isset($data['leave_type_id']) ? LeaveType::query()->findOrFail($data['leave_type_id']) : null,
            (int) $data['days_x100'],
            $data['reason'],
            $request->user(),
        );

        return redirect()->route('leave.index')->with('status', 'اصلاح ماندهٔ مرخصی ثبت شد.');
    }

    /**
     * Display rows for active employees that have at least one ledger movement.
     *
     * @return list<array<string, mixed>>
     */
    private function balanceRows(Company $company, User $user, Collection $employees, Collection $leaveTypes): array
    {
        $names = $employees->keyBy('id');
        $types = $leaveTypes->keyBy('id');
        $format = static fn (int $daysX100): string => number_format($daysX100 / 100, 2, '.', '');
        $rows = [];

        foreach ($this->balanceService->balancesForCompany($company, $user) as $balance) {
            if ($balance['by_type'] === []) {
                continue;
            }

            $details = [];

            foreach ($balance['by_type'] as $typeId => $daysX100) {
                $details[] = ['label' => $types->get($typeId)?->name_fa ?? 'بدون نوع', 'days' => $format($daysX100)];
            }

            $rows[] = [
                'name' => $names->get($balance['employee_id'])?->full_name ?? '—',
                'employee_no' => $balance['employee_no'],
                'days' => $format($balance['days_x100']),
                'negative' => $balance['days_x100'] < 0,
                'details' => $details,
            ];
        }

        return $rows;
    }

    private function company(Request $request): Company
    {
        $companyId = $request->user()?->company_id;

        abort_if($companyId === null, 403);

        return Company::query()->findOrFail($companyId);
    }
}
