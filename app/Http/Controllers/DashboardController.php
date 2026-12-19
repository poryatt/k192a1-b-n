<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Employee;
use App\Support\Jalali;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $company = $user->company;

        abort_if($company === null, 403, 'حساب کاربری به هیچ شرکتی متصل نیست.');

        $employeeCounts = Employee::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $recentAudit = $user->can('audit.view')
            ? (new AuditLog)->query()
                ->where('company_id', $company->id)
                ->latest('created_at')
                ->limit(5)
                ->get()
            : collect();

        return view('dashboard', [
            'company' => $company,
            'employeeCounts' => $employeeCounts,
            'branchCount' => $company->branches()->count(),
            'departmentCount' => $company->departments()->count(),
            'positionCount' => $company->positions()->count(),
            'recentAudit' => $recentAudit,
            'today' => Jalali::date(now()),
        ]);
    }
}
