<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ResetPasswordRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ResetPasswordController extends Controller
{
    public function create(Request $request, string $token): View
    {
        return view('auth.reset-password', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function store(ResetPasswordRequest $request): RedirectResponse
    {
        $credentials = $request->only('email', 'password', 'password_confirmation', 'token');
        $credentials['email'] = Str::lower(trim((string) $credentials['email']));

        $status = Password::reset($credentials, function (User $user, string $password): void {
            DB::transaction(function () use ($user, $password): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();

                // A reset invalidates every existing session for the account.
                DB::table('sessions')->where('user_id', $user->id)->delete();

                AuditLog::record('auth.password_reset', User::class, $user->id, $user->company_id);
            });

            event(new PasswordReset($user));
        });

        if ($status === Password::PASSWORD_RESET) {
            return redirect()
                ->route('login')
                ->with('status', 'رمز عبور با موفقیت تغییر کرد. اکنون با رمز تازه وارد شوید.');
        }

        throw ValidationException::withMessages([
            'email' => 'پیوند بازیابی رمز عبور نامعتبر یا منقضی شده است. دوباره درخواست دهید.',
        ]);
    }
}
