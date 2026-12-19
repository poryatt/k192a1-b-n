<?php

namespace App\Http\Controllers\Audit;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->can('audit.view'), 403);

        $action = (string) $request->query('action', '');

        $logs = (new AuditLog)->query()
            ->where('company_id', $request->user()->company_id)
            ->when($action !== '', fn ($query) => $query->where('action', $action))
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        $actions = (new AuditLog)->query()
            ->where('company_id', $request->user()->company_id)
            ->select('action')
            ->distinct()
            ->orderBy('action')
            ->pluck('action');

        return view('audit.index', [
            'logs' => $logs,
            'actions' => $actions,
            'action' => $action,
        ]);
    }
}
