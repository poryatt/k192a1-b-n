<?php

namespace App\Http\Controllers\Filings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Filings\GenerateStatutoryFilingRequest;
use App\Models\Company;
use App\Models\PayrollRun;
use App\Models\StatutoryFiling;
use App\Services\Filings\StatutoryFilingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class StatutoryFilingController extends Controller
{
    private const PER_PAGE = 15;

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
    private const MAPPING_KEYS = [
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

        $companyId = (int) $request->user()->company_id;

        return view('filings.index', [
            'runs' => $this->terminalRuns($companyId),
            'filings' => StatutoryFiling::query()
                ->where('company_id', $companyId)
                ->with(['payrollRun.payPeriod', 'errors'])
                ->orderByDesc('id')
                ->paginate(self::PER_PAGE),
            'kindLabels' => self::KIND_LABELS,
            'mappingKeys' => self::MAPPING_KEYS,
            'mappingLabel' => StatutoryFiling::MAPPING_LABEL,
            'canExport' => $request->user()->can('filings.export'),
        ]);
    }

    public function store(GenerateStatutoryFilingRequest $request): RedirectResponse
    {
        $companyId = (int) $request->user()->company_id;

        try {
            $this->filings->generate(
                Company::query()->findOrFail($companyId),
                PayrollRun::query()->where('company_id', $companyId)->findOrFail($request->integer('payroll_run_id')),
                (string) $request->validated('kind'),
                $request->integer('year_jalali'),
                $request->filled('month_jalali') ? $request->integer('month_jalali') : null,
                $request->user(),
                $request->validated('column_map') ?? [],
            );
        } catch (AuthorizationException) {
            abort(403);
        } catch (ValidationException $exception) {
            return $this->failure($exception, $request)->withInput();
        }

        return redirect()->route('filings.index')->with('status', 'گزارش حقوقی تولید شد.');
    }

    public function export(Request $request, StatutoryFiling $filing): Response|RedirectResponse
    {
        abort_unless($request->user()->can('filings.export'), 403);

        try {
            $file = $this->filings->export($filing, $request->user());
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

    /**
     * @return Collection<int, PayrollRun>
     */
    private function terminalRuns(int $companyId): Collection
    {
        return PayrollRun::query()
            ->where('company_id', $companyId)
            ->where('status', 'locked')
            ->whereNull('superseded_by_run_id')
            ->with('payPeriod')
            ->orderByDesc('id')
            ->get();
    }

    private function failure(ValidationException $exception, Request $request): RedirectResponse
    {
        if ($request->expectsJson()) {
            throw $exception;
        }

        return back(fallback: route('filings.index'))->withErrors($exception->errors());
    }
}
