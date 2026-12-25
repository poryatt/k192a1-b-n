<?php

namespace App\Http\Controllers\Ops;

use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\PayrollRun;
use App\Services\Ops\DataExportService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class DataExportController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const TYPE_LABELS = [
        'employees' => 'کارکنان',
        'contracts' => 'قراردادها',
        'runs' => 'دورهٔ حقوق قفل‌شده',
    ];

    public function __construct(private readonly DataExportService $exports) {}

    public function index(Request $request): View
    {
        $this->authorizeExports($request);
        $company = $this->company($request);

        return view('exports.index', [
            'typeLabels' => self::TYPE_LABELS,
            'runs' => PayrollRun::query()
                ->where('company_id', $company->id)
                ->where('status', 'locked')
                ->whereNull('superseded_by_run_id')
                ->with('payPeriod')
                ->orderByDesc('id')
                ->get(),
            'recent' => $this->exports->recentExports($company),
            'timezone' => $company->timezone,
        ]);
    }

    public function export(Request $request): Response|RedirectResponse
    {
        $this->authorizeExports($request);
        $company = $this->company($request);

        try {
            $data = $this->validateExport($request, (int) $company->id);
            $run = $data['type'] === 'runs'
                ? PayrollRun::query()->where('company_id', $company->id)->find((int) $data['payroll_run_id'])
                : null;
            $file = $this->exports->export($company, $data['type'], $request->user(), $run);
        } catch (AuthorizationException) {
            abort(403);
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                throw $exception;
            }

            return redirect()->route('exports.index')->withErrors($exception->errors())->withInput();
        }

        return response($file['content'], 200, [
            'Content-Type' => $file['mime'],
            'Content-Disposition' => 'attachment; filename="'.$file['filename'].'"',
            'X-Export-Checksum' => $file['checksum'],
            'X-Export-Rows' => (string) $file['row_count'],
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function authorizeExports(Request $request): void
    {
        abort_unless((bool) $request->user()?->can('exports.run'), 403, DataExportService::DENIED_MESSAGE);
    }

    private function company(Request $request): Company
    {
        return Company::query()->findOrFail($request->user()->company_id);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateExport(Request $request, int $companyId): array
    {
        $validator = Validator::make($request->all(), [
            'type' => ['required', 'string', Rule::in(DataExportService::TYPES)],
            'payroll_run_id' => [
                'nullable',
                'integer',
                Rule::exists('payroll_runs', 'id')->where(fn ($query) => $query->where('company_id', $companyId)),
            ],
        ], [
            'type.required' => 'نوع خروجی را انتخاب کنید.',
            'type.string' => DataExportService::INVALID_TYPE_MESSAGE,
            'type.in' => DataExportService::INVALID_TYPE_MESSAGE,
            'payroll_run_id.integer' => 'شناسهٔ دورهٔ حقوق معتبر نیست.',
            'payroll_run_id.exists' => 'دورهٔ حقوق انتخاب‌شده در این شرکت وجود ندارد.',
        ]);

        $validator->after(function ($validator) use ($request): void {
            if ($request->input('type') === 'runs' && ! $request->filled('payroll_run_id')) {
                $validator->errors()->add('payroll_run_id', 'برای خروجی دورهٔ حقوق، دورهٔ حقوق قفل‌شده را انتخاب کنید.');
            }
        });

        return $validator->validate();
    }
}
