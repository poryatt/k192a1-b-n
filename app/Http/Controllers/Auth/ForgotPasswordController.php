<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ForgotPasswordRequest;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ForgotPasswordController extends Controller
{
    public const GENERIC_STATUS = 'اگر این ایمیل در سامانه ثبت شده باشد، پیوند بازیابی رمز عبور ارسال می‌شود.';

    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(ForgotPasswordRequest $request): RedirectResponse
    {
        $email = Str::lower(trim((string) $request->validated('email')));

        $status = Password::sendResetLink(['email' => $email]);

        if ($status === Password::RESET_LINK_SENT) {
            $user = User::query()->where('email', $email)->first();

            if ($user !== null) {
                AuditLog::record('auth.password_reset_requested', User::class, $user->id, $user->company_id);
            }
        }

        // Deliberately identical for sent, unknown and throttled requests to avoid account enumeration.
        return back()->with('status', self::GENERIC_STATUS);
    }
}
