<?php

namespace App\Http\Controllers\Deadlines;

use App\Http\Controllers\Controller;
use App\Models\DeadlineOccurrence;
use App\Models\Notification;
use App\Models\PayPeriod;
use App\Models\User;
use App\Services\Deadlines\DeadlineService;
use App\Services\Notifications\NotificationService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DeadlineController extends Controller
{
    public function __construct(
        private readonly DeadlineService $deadlines,
        private readonly NotificationService $notifications,
    ) {}

    public function index(Request $request): View
    {
        $user = $this->actor($request, 'deadlines.view', DeadlineService::VIEW_DENIED_MESSAGE);
        $canManage = $user->can('deadlines.manage');
        $occurrences = $this->deadlines->occurrencesFor($user->company, $user);

        return view('deadlines.index', [
            'pending' => $occurrences->where('status', 'pending'),
            'completed' => $occurrences->where('status', 'completed'),
            'notifications' => $this->notifications->notificationsFor($user),
            'periods' => $canManage
                ? PayPeriod::query()
                    ->where('company_id', $user->company_id)
                    ->where('status', 'closed')
                    ->orderByDesc('end_date')
                    ->get()
                : collect(),
            'canManage' => $canManage,
            'timezone' => $user->company->timezone,
        ]);
    }

    public function sync(Request $request): RedirectResponse
    {
        $user = $this->actor($request, 'deadlines.manage', DeadlineService::MANAGE_DENIED_MESSAGE);
        $data = $request->validate([
            'pay_period_id' => [
                'nullable',
                'integer',
                Rule::exists('pay_periods', 'id')->where(fn ($query) => $query->where('company_id', $user->company_id)),
            ],
        ], [
            'pay_period_id.integer' => 'شناسهٔ دورهٔ کارکرد معتبر نیست.',
            'pay_period_id.exists' => DeadlineService::UNKNOWN_PERIOD_MESSAGE,
        ]);

        $period = isset($data['pay_period_id'])
            ? PayPeriod::query()->where('company_id', $user->company_id)->findOrFail((int) $data['pay_period_id'])
            : null;

        try {
            $result = $this->deadlines->syncForCompany($user->company, $user, $period);
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        } catch (ValidationException $exception) {
            return $this->failure($exception, $request);
        }

        if ($result['reason'] === 'rule_pack_incomplete') {
            return redirect()->route('deadlines.index')
                ->with('warning', 'بستهٔ قواعد تأییدشدهٔ معتبر برای محاسبهٔ مهلت‌ها موجود نیست؛ مهلتی ایجاد نشد.');
        }

        return redirect()->route('deadlines.index')->with('status', 'مهلت‌های قانونی همگام‌سازی شد.');
    }

    public function complete(Request $request, DeadlineOccurrence $deadline): RedirectResponse
    {
        $user = $this->actor($request, 'deadlines.manage', DeadlineService::MANAGE_DENIED_MESSAGE);
        $data = $request->validate([
            'completion_note' => ['nullable', 'string', 'max:255'],
        ], [
            'completion_note.string' => 'یادداشت تکمیل معتبر نیست.',
            'completion_note.max' => 'یادداشت تکمیل حداکثر ۲۵۵ نویسه است.',
        ]);

        try {
            $this->deadlines->complete($deadline, $user, $data['completion_note'] ?? null);
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        } catch (ValidationException $exception) {
            return $this->failure($exception, $request);
        }

        return redirect()->route('deadlines.index')->with('status', 'مهلت قانونی تکمیل شد.');
    }

    public function markRead(Request $request, Notification $notification): RedirectResponse
    {
        try {
            $this->notifications->markRead($notification, $request->user());
        } catch (AuthorizationException $exception) {
            abort(403, $exception->getMessage());
        }

        return redirect()->route('deadlines.index')->with('status', 'اعلان خوانده شد.');
    }

    private function actor(Request $request, string $permission, string $deniedMessage): User
    {
        $user = $request->user();
        abort_unless($user->company_id !== null && $user->can($permission), 403, $deniedMessage);

        return $user;
    }

    private function failure(ValidationException $exception, Request $request): RedirectResponse
    {
        if ($request->expectsJson()) {
            throw $exception;
        }

        return redirect()->route('deadlines.index')->withErrors($exception->errors());
    }
}
