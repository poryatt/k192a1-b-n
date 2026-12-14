<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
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

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $company = $request->user()->company;
        abort_if($company === null, 403);

        // Normalize before validation so case/whitespace variants cannot bypass uniqueness.
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email'))),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:150', Rule::unique('users', 'email')],
            'role' => ['required', 'string', Rule::in(array_keys(User::ROLE_LABELS))],
            'password' => [
                'required',
                'confirmed',
                Password::min(12)->letters()->numbers()->symbols(),
            ],
        ], $this->validationMessages());

        $user = DB::transaction(function () use ($company, $data): User {
            $user = User::query()->create([
                'company_id' => $company->id,
                'name' => $data['name'],
                'email' => Str::lower(trim($data['email'])),
                'password' => $data['password'],
                'status' => 'active',
            ]);

            $user->assignRole($data['role']);

            AuditLog::record(
                action: 'user.created',
                entityType: User::class,
                entityId: $user->id,
                companyId: $company->id,
                after: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $data['role'],
                    'status' => $user->status,
                ],
            );

            return $user;
        });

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

        $role = $user->getRoleNames()->first();

        DB::transaction(function () use ($user, $role): void {
            $before = ['status' => $user->status, 'role' => $role];

            $user->forceFill([
                'status' => 'suspended',
                'remember_token' => null,
            ])->save();

            DB::table('sessions')->where('user_id', $user->id)->delete();

            AuditLog::record(
                action: 'user.deactivated',
                entityType: User::class,
                entityId: $user->id,
                companyId: $user->company_id,
                before: $before,
                after: ['status' => 'suspended', 'role' => $role],
            );
        });

        return redirect()
            ->route('settings.users.index')
            ->with('status', 'حساب کاربر غیرفعال شد و نشست‌های فعال آن بسته شد.');
    }

    public function activate(User $user): RedirectResponse
    {
        $this->authorize('activate', $user);

        $role = $user->getRoleNames()->first();

        DB::transaction(function () use ($user, $role): void {
            $before = ['status' => $user->status, 'role' => $role];

            $user->forceFill(['status' => 'active'])->save();

            AuditLog::record(
                action: 'user.activated',
                entityType: User::class,
                entityId: $user->id,
                companyId: $user->company_id,
                before: $before,
                after: ['status' => 'active', 'role' => $role],
            );
        });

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

    /**
     * @return array<string, string>
     */
    private function validationMessages(): array
    {
        return [
            'name.required' => 'نام کاربر را وارد کنید.',
            'email.required' => 'ایمیل کاربر را وارد کنید.',
            'email.email' => 'قالب ایمیل معتبر نیست.',
            'email.unique' => 'این ایمیل قبلاً در سامانه ثبت شده است.',
            'role.required' => 'نقش کاربر را انتخاب کنید.',
            'role.in' => 'نقش انتخاب‌شده مجاز نیست.',
            'password.required' => 'رمز عبور را وارد کنید.',
            'password.confirmed' => 'تکرار رمز عبور با رمز عبور مطابقت ندارد.',
            'password.min' => 'رمز عبور باید حداقل ۱۲ نویسه باشد.',
            'password.letters' => 'رمز عبور باید حداقل یک حرف داشته باشد.',
            'password.numbers' => 'رمز عبور باید حداقل یک رقم داشته باشد.',
            'password.symbols' => 'رمز عبور باید حداقل یک نویسهٔ ویژه داشته باشد.',
        ];
    }
}
