<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreUserRequest;
use App\Models\User;
use App\Services\Identity\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly UserService $userService) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $company = $request->user()->company;
        abort_if($company === null, 403);

        return view('settings.users.index', [
            'users' => User::query()
                ->where('company_id', $company->id)
                ->with('roles')
                ->orderBy('name')
                ->paginate(25),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('settings.users.create', [
            'roles' => User::ROLE_LABELS,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $company = $request->user()->company;
        abort_if($company === null, 403);

        $data = $request->validated();
        $user = $this->userService->create($company->id, $data);

        return redirect()
            ->route('settings.users.index')
            ->with('status', 'کاربر «'.$user->name.'» با نقش '.User::ROLE_LABELS[$data['role']].' ایجاد شد.');
    }

    public function deactivate(User $user): RedirectResponse
    {
        $this->authorize('deactivate', $user);

        if ($user->hasRole('owner') && $this->activeOwnerCount((int) $user->company_id) <= 1) {
            return back()->withErrors([
                'user' => 'آخرین مالک فعال شرکت را نمی‌توان غیرفعال کرد؛ ابتدا مالک فعال دیگری تعیین کنید.',
            ]);
        }

        $this->userService->deactivate($user);

        return redirect()
            ->route('settings.users.index')
            ->with('status', 'حساب کاربر غیرفعال شد و نشست‌های فعال آن بسته شد.');
    }

    public function activate(User $user): RedirectResponse
    {
        $this->authorize('activate', $user);

        $this->userService->activate($user);

        return redirect()
            ->route('settings.users.index')
            ->with('status', 'حساب کاربر فعال شد.');
    }

    private function activeOwnerCount(int $companyId): int
    {
        return User::query()
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->role('owner')
            ->count();
    }
}
