<?php

namespace App\View\Composers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\View\View;

class ShellComposer
{
    public function compose(View $view): void
    {
        $shellUser = auth()->user();
        $shellCompany = $shellUser?->company;
        $shellRole = User::ROLE_LABELS[$shellUser?->getRoleNames()->first()] ?? 'کاربر';
        $initial = $shellUser ? mb_substr($shellUser->name, 0, 1) : 'ک';
        $shellNotifications = $shellCompany
            ? AuditLog::where('company_id', $shellCompany->id)->latest()->limit(6)->get()
            : collect();
        $shellTodayCount = $shellCompany
            ? AuditLog::where('company_id', $shellCompany->id)->where('created_at', '>=', now()->startOfDay())->count()
            : 0;
        $shellAuditMap = require resource_path('views/partials/audit-map.php');

        $view->with([
            'shellUser' => $shellUser,
            'shellCompany' => $shellCompany,
            'shellRole' => $shellRole,
            'initial' => $initial,
            'shellNotifications' => $shellNotifications,
            'shellTodayCount' => $shellTodayCount,
            'shellAuditMap' => $shellAuditMap,
        ]);
    }
}
