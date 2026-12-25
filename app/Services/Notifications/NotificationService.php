<?php

namespace App\Services\Notifications;

use App\Models\Company;
use App\Models\DeadlineOccurrence;
use App\Models\Notification;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Persists permission-scoped notices and sends their plain-text mail.
 *
 * Delivery is best effort through the configured mailer (default: log).
 */
class NotificationService
{
    public const DENIED_MESSAGE = 'اجازهٔ دسترسی به این اعلان را ندارید.';

    /**
     * Existing rows are never updated or mailed again. Mail waits for the
     * outermost commit, so mailed_count is 0 when the caller holds a
     * transaction open.
     *
     * @param  array<string, mixed>  $data
     * @return array{recipient_count: int, created_count: int, existing_count: int, mailed_count: int}
     */
    public function notifyPermission(
        Company $company,
        string $permission,
        string $type,
        string $titleFa,
        string $bodyFa,
        string $dedupeKey,
        array $data = [],
        ?DeadlineOccurrence $deadline = null,
        bool $sendMail = true,
        ?User $actor = null,
    ): array {
        $mailed = 0;

        $counts = DB::transaction(function () use ($company, $permission, $type, $titleFa, $bodyFa, $dedupeKey, $data, $deadline, $sendMail, &$mailed): array {
            $recipients = User::query()
                ->permission($permission)
                ->where('company_id', $company->id)
                ->where('status', 'active')
                ->orderBy('id')
                ->get();

            $created = 0;

            foreach ($recipients as $user) {
                $notification = Notification::withoutGlobalScopes()->firstOrCreate(
                    ['company_id' => $company->id, 'user_id' => $user->id, 'dedupe_key' => $dedupeKey],
                    [
                        'permission' => $permission,
                        'deadline_occurrence_id' => $deadline?->id,
                        'type' => $type,
                        'title_fa' => $titleFa,
                        'body_fa' => $bodyFa,
                        'data_json' => $data,
                        'read_at' => null,
                    ],
                );

                if (! $notification->wasRecentlyCreated) {
                    continue;
                }

                $created++;
                $email = trim((string) $user->email);

                if ($sendMail && $email !== '') {
                    DB::afterCommit(function () use ($email, $titleFa, $bodyFa, &$mailed): void {
                        if ($this->send($email, $titleFa, $bodyFa)) {
                            $mailed++;
                        }
                    });
                }
            }

            return [
                'recipient_count' => $recipients->count(),
                'created_count' => $created,
                'existing_count' => $recipients->count() - $created,
            ];
        });

        return [...$counts, 'mailed_count' => $mailed];
    }

    /**
     * @return Collection<int, Notification>
     */
    public function notificationsFor(User $user, int $limit = 20): Collection
    {
        return Notification::withoutGlobalScopes()
            ->where('company_id', $user->company_id)
            ->where('user_id', $user->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function unreadCount(User $user): int
    {
        return Notification::withoutGlobalScopes()
            ->where('company_id', $user->company_id)
            ->where('user_id', $user->id)
            ->whereNull('read_at')
            ->count();
    }

    public function markRead(Notification $notification, User $actor): Notification
    {
        if (
            $actor->company_id === null
            || (int) $notification->company_id !== (int) $actor->company_id
            || (int) $notification->user_id !== (int) $actor->id
        ) {
            throw new AuthorizationException(self::DENIED_MESSAGE);
        }

        if ($notification->read_at === null) {
            $notification->forceFill(['read_at' => now()])->save();
        }

        return $notification;
    }

    /** A failed send is swallowed so no address reaches logs or responses. */
    private function send(string $email, string $titleFa, string $bodyFa): bool
    {
        try {
            Mail::raw($bodyFa."\n\n".$titleFa, static function ($message) use ($email, $titleFa): void {
                $message->to($email)->subject($titleFa);
            });
        } catch (Throwable) {
            return false;
        }

        return true;
    }
}
