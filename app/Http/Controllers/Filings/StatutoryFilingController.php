<?php

namespace App\Http\Controllers\Filings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Filings\GenerateStatutoryFilingRequest;
use App\Models\Company;
use App\Models\PayrollRun;
use App\Models\StatutoryFiling;
use App\Models\User;
use App\Services\Filings\StatutoryFilingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class StatutoryFilingController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const KIND_LABELS = [
        'insurance' => 'فهرست بیمه ماهانه',
        'tax_monthly' => 'گزارش مالیات ماهانه',
        'tax_annual' => 'گزارش مالیات سالانه',
    ];

    /**
     * @var list<string>
     */
    private const COLUMN_KEYS = [
        'employee_no',
        'employee_name',
        'national_id',
        'insurance_number',
        'month_jalali',
        'rule_key',
        'category',
        'amount_rial',
        'mapping_label',
    ];

    public function __construct(private readonly StatutoryFilingService $filings) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()->can('filings.view'), 403);

        $companyId = (int) $this->actor($request)->company_id;

        return view('filings.index', [
            'runs' => PayrollRun::query()
                ->where('company_id', $companyId)
                ->where('status', 'locked')
                ->whereNull('superseded_by_run_id')
                ->with('payPeriod')
                ->orderByDesc('id')
                ->get(),
            'filings' => StatutoryFiling::query()
                ->where('company_id', $companyId)
                ->with(['payrollRun.payPeriod', 'errors'])
                ->orderByDesc('generated_at')
                ->orderByDesc('id')
                ->paginate(15)
                ->withQueryString(),
            'kindLabels' => self::KIND_LABELS,
            'columnKeys' => self::COLUMN_KEYS,
            'canExport' => $request->user()->can('filings.export'),
        ]);
    }

    public function store(GenerateStatutoryFilingRequest $request): RedirectResponse
    {
        abort_unless($request->user()->can('filings.view'), 403);

        $user = $this->actor($request);
        $data = $request->validated();
        $company = Company::query()->findOrFail($user->company_id);
        $run = PayrollRun::query()
            ->where('company_id', $user->company_id)
            ->findOrFail((int) $data['payroll_run_id']);

        try {
            $this->filings->generate(
                $company,
                $run,
                $data['kind'],
                (int) $data['year_jalali'],
                isset($data['month_jalali']) ? (int) $data['month_jalali'] : null,
                $user,
                $data['column_map'] ?? [],
            );
        } catch (AuthorizationException) {
            abort(403);
        } catch (ValidationException $exception) {
            return $this->failure($exception, $request)->withInput();
        }

        return redirect()
            ->route('filings.index')
            ->with('status', 'گزارش حقوقی تولید شد.');
    }

    public function export(Request $request, StatutoryFiling $filing): Response|RedirectResponse
    {
        abort_unless($request->user()->can('filings.export'), 403);

        try {
            $file = $this->filings->export($filing, $this->actor($request));
        } catch (AuthorizationException) {
            abort(403);
        } catch (ValidationException $exception) {
            return $this->failure($exception, $request);
        }

        return response($file['content'], 200, [
            'Content-Type' => $file['mime'],
            'Content-Disposition' => 'attachment; filename="'.$file['filename'].'"',
            'X-Export-Checksum' => $file['checksum'],
            'Cache-Control' => 'no-store',
        ]);
    }

    private function actor(Request $request): User
    {
        $user = $request->user();
        abort_if($user === null || $user->company_id === null, 403);

        return $user;
    }

    private function failure(ValidationException $exception, Request $request): RedirectResponse
    {
        if ($request->expectsJson()) {
            throw $exception;
        }

        return redirect()->route('filings.index')->withErrors($exception->errors());
    }
}
