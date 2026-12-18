<?php

namespace App\Http\Controllers\Leave;

use App\Http\Controllers\Controller;
use App\Http\Requests\Concerns\NormalizesCanonicalDates;
use App\Http\Requests\Leave\StoreLeaveEntryRequest;
use App\Http\Requests\Leave\StoreLeaveTypeRequest;
use App\Http\Requests\Leave\UpdateLeaveEntryRequest;
use App\Models\Company;
use App\Models\Employee;
use App\Models\LeaveEntry;
use App\Models\LeaveType;
use App\Services\Time\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeaveController extends Controller
{
    use NormalizesCanonicalDates;

    private const INDEX_PER_PAGE = 15;

    public function __construct(private readonly LeaveService $leaveService) {}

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

        return view('leave.index', [
            'entries' => $entries,
            'employees' => Employee::query()
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->get(),
            'leaveTypes' => LeaveType::query()
                ->orderBy('name_fa')
                ->get(),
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

        $type = $this->leaveService->createType($company, $request->validated());

        return redirect()
            ->route('leave.index')
            ->with('status', "نوع مرخصی «{$type->name_fa}» ثبت شد.");
    }

    public function storeEntry(StoreLeaveEntryRequest $request): RedirectResponse
    {
        $company = $this->company($request);

        $entry = $this->leaveService->createEntry($company, $request->validated());

        return redirect()
            ->route('leave.index')
            ->with('status', "درخواست مرخصی برای «{$entry->employee->full_name}» ثبت شد و در انتظار تأیید است.");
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
                ->orderBy('name_fa')
                ->get(),
        ]);
    }

    public function updateEntry(UpdateLeaveEntryRequest $request, LeaveEntry $leaveEntry): RedirectResponse
    {
        $entry = $this->leaveService->updateEntry($leaveEntry, $request->validated());

        return redirect()
            ->route('leave.index')
            ->with('status', "درخواست مرخصی «{$entry->employee->full_name}» ویرایش شد.");
    }

    public function approve(LeaveEntry $leaveEntry): RedirectResponse
    {
        $this->authorize('approve', $leaveEntry);

        $entry = $this->leaveService->approve($leaveEntry);

        return redirect()
            ->route('leave.index')
            ->with('status', "درخواست مرخصی «{$entry->employee->full_name}» تأیید شد.");
    }

    public function reject(LeaveEntry $leaveEntry): RedirectResponse
    {
        $this->authorize('reject', $leaveEntry);

        $entry = $this->leaveService->reject($leaveEntry);

        return redirect()
            ->route('leave.index')
            ->with('status', "درخواست مرخصی «{$entry->employee->full_name}» رد شد.");
    }

    public function cancel(Request $request, LeaveEntry $leaveEntry): RedirectResponse
    {
        $this->authorize('cancel', $leaveEntry);

        $data = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ], [
            'reason.max' => 'دلیل لغو نمی‌تواند بیش از ۵۰۰ نویسه باشد.',
        ]);

        $entry = $this->leaveService->cancel($leaveEntry, $data['reason'] ?? null);

        return redirect()
            ->route('leave.index')
            ->with('status', "درخواست مرخصی «{$entry->employee->full_name}» لغو شد.");
    }

    private function company(Request $request): Company
    {
        $companyId = $request->user()?->company_id;

        abort_if($companyId === null, 403);

        return Company::query()->findOrFail($companyId);
    }
}
