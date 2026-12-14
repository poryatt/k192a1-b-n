<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class ResetPasswordNotification extends Notification
{
    public function __construct(public readonly string $token) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $minutes = (int) config(
            'auth.passwords.'.config('auth.defaults.passwords').'.expire',
            60,
        );

        $url = url(route('password.reset', [
            'token' => $this->token,
            'email' => $notifiable->getEmailForPasswordReset(),
        ], false));

        return (new MailMessage)
            ->subject('بازیابی رمز عبور — کابین')
            ->greeting('سلام '.$notifiable->name)
            ->line('درخواستی برای بازیابی رمز عبور حساب کابین شما ثبت شد.')
            ->action('تعیین رمز عبور تازه', $url)
            ->line('این پیوند تا '.$this->persianDigits($minutes).' دقیقه معتبر است و فقط یک بار قابل استفاده است.')
            ->line('اگر این درخواست را شما ثبت نکرده‌اید، این ایمیل را نادیده بگیرید؛ رمز عبور فعلی شما تغییر نمی‌کند.');
    }

    private function persianDigits(int $value): string
    {
        return strtr((string) $value, [
            '0' => '۰', '1' => '۱', '2' => '۲', '3' => '۳', '4' => '۴',
            '5' => '۵', '6' => '۶', '7' => '۷', '8' => '۸', '9' => '۹',
        ]);
    }
}
