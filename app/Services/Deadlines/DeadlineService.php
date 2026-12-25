<?php

namespace App\Services\Deadlines;

use App\Exceptions\Rules\MissingRulePack;
use App\Exceptions\Rules\MissingRuleValue;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\DeadlineOccurrence;
use App\Models\PayPeriod;
use App\Models\RulePack;
use App\Models\User;
use App\Services\Notifications\NotificationService;
use App\Services\Rules\RulePackResolver;
use App\Support\Jalali;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Statutory deadline occurrences. Every offset and warning window comes from
 * the approved rule pack effective at the period end; nothing is assumed.
 */
class DeadlineService
{
    public const VIEW_DENIED_MESSAGE = 'اجازهٔ مشاهدهٔ مهلت‌های قانونی را ندارید.';

    public const MANAGE_DENIED_MESSAGE = 'فقط مالک شرکت می‌تواند مهلت‌های قانونی را مدیریت کند.';

    public const UNKNOWN_PERIOD_MESSAGE = 'دورهٔ کارکرد انتخاب‌شده در این شرکت وجود ندارد.';

    private const GENERIC_LABELS = [
        'insurance' => 'مهلت بیمه',
        'tax' => 'مهلت مالیات',
    ];

    public function __construct(
        private readonly RulePackResolver $rules,
        private readonly NotificationService $notifications,
    ) {}

    /**
     * Creates the missing occurrences of one period; existing ones stay as they are.
     *
     * @return array{created: int, existing: int, notified: int, skipped_kinds: list<string>, reason: ?string}
     */
    public function sync(Company $company, PayPeriod $period, User $actor): array
    {
        $this->assertCanManage($company, $actor);
        $this->assertOwnPeriod($company, $period);

        return DB::transaction(function () use ($company, $period, $actor): array {
            $pack = $this->packFor($company, $period->end_date);
            $result = ['created' => 0, 'existing' => 0, 'notified' => 0, 'skipped_kinds' => [], 'reason' => null];

            foreach (DeadlineOccurrence::KINDS as $kind) {
                $ruleKey = 'deadline.'.$kind.'.offset_days';
                $offset = $pack === null ? null : $this->days($pack, $ruleKey, $company);

                if ($offset === null) {
                    $result['skipped_kinds'][] = $kind;

                    continue;
                }

                $occurrence = DeadlineOccurrence::withoutGlobalScopes()->firstOrCreate(
                    ['company_id' => $company->id, 'pay_period_id' => $period->id, 'kind' => $kind],
                    [
                        'rule_key' => $ruleKey,
                        'label_fa' => $this->label($pack, $kind, $company),
                        'due_date' => $period->end_date->copy()->addDays($offset)->toDateString(),
                        'period_end_date' => $period->end_date->toDateString(),
                        'penalty_note' => DeadlineOccurrence::PENALTY_NOTE,
                        'resolved_rule_pack_id' => $pack->id,
                        'status' => 'pending',
                    ],
                );

                if ($occurrence->wasRecentlyCreated) {
                    $result['created']++;
                    $this->audit('deadline.generated', $occurrence, [
                        'deadline_id' => $occurrence->id,
                        'pay_period_id' => $occurrence->pay_period_id,
                        'kind' => $kind,
                        'due_date' => $occurrence->due_date->toDateString(),
                        'resolved_rule_pack_id' => $occurrence->resolved_rule_pack_id,
                    ]);
                } else {
                    $result['existing']++;
                }

                $result['notified'] += $this->notifyDeadline($occurrence, $actor)['created_count'];
            }

            if (count($result['skipped_kinds']) === count(DeadlineOccurrence::KINDS)) {
                $result['reason'] = 'rule_pack_incomplete';
            }

            return $result;
        });
    }

    /**
     * @return array{created: int, existing: int, notified: int, skipped_kinds: list<string>, reason: ?string, periods: int}
     */
    public function syncForCompany(Company $company, User $actor, ?PayPeriod $period = null): array
    {
        $this->assertCanManage($company, $actor);

        if ($period !== null) {
            $this->assertOwnPeriod($company, $period);
        }

        return DB::transaction(function () use ($company, $actor, $period): array {
            $periods = $period !== null ? collect([$period]) : PayPeriod::withoutGlobalScopes()
                ->where('company_id', $company->id)
                ->where('status', 'closed')
                ->orderBy('end_date')
                ->orderBy('id')
                ->get();

            $total = ['created' => 0, 'existing' => 0, 'notified' => 0, 'skipped_kinds' => [], 'reason' => null, 'periods' => $periods->count()];
            $incomplete = 0;

            foreach ($periods as $each) {
                $result = $this->sync($company, $each, $actor);

                foreach (['created', 'existing', 'notified'] as $counter) {
                    $total[$counter] += $result[$counter];
                }

                $total['skipped_kinds'] = array_values(array_unique([...$total['skipped_kinds'], ...$result['skipped_kinds']]));
                $incomplete += $result['reason'] === 'rule_pack_incomplete' ? 1 : 0;
            }

            if ($incomplete > 0 && $incomplete === $periods->count()) {
                $total['reason'] = 'rule_pack_incomplete';
            }

            return $total;
        });
    }

    public function complete(DeadlineOccurrence $deadline, User $actor, ?string $note = null): DeadlineOccurrence
    {
        $this->assertCanManage($deadline->company, $actor);

        $note = trim((string) $note);

        return DB::transaction(function () use ($deadline, $actor, $note): DeadlineOccurrence {
            $locked = DeadlineOccurrence::withoutGlobalScopes()
                ->where('company_id', $deadline->company_id)
                ->lockForUpdate()
                ->findOrFail($deadline->id);

            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['deadline' => 'این مهلت قانونی قبلاً تکمیل شده است.']);
            }

            if (mb_strlen($note) > 255) {
                throw ValidationException::withMessages(['completion_note' => 'یادداشت تکمیل حداکثر ۲۵۵ نویسه است.']);
            }

            $locked->update([
                'status' => 'completed',
                'completed_by' => $actor->id,
                'completed_at' => now(),
                'completion_note' => $note === '' ? null : $note,
            ]);

            $this->audit('deadline.completed', $locked, [
                'deadline_id' => $locked->id,
                'kind' => $locked->kind,
                'due_date' => $locked->due_date->toDateString(),
                'completed_by' => $actor->id,
            ]);

            return $locked;
        });
    }

    /**
     * Raises an overdue or due-soon notice; each is sent once per due date.
     *
     * @return array{type: ?string, recipient_count: int, created_count: int}
     */
    public function notifyDeadline(DeadlineOccurrence $deadline, User $actor): array
    {
        $company = $deadline->company;
        $this->assertCanManage($company, $actor);

        $none = ['type' => null, 'recipient_count' => 0, 'created_count' => 0];

        if ($deadline->status !== 'pending') {
            return $none;
        }

        return DB::transaction(function () use ($deadline, $company, $actor, $none): array {
            $today = CarbonImmutable::now($company->timezone ?? config('app.timezone'));
            $due = $deadline->due_date->toDateString();
            $type = null;

            if ($due < $today->toDateString()) {
                $type = 'deadline.overdue';
            } else {
                $pack = $this->packFor($company, $deadline->period_end_date);
                $window = $pack === null ? null : $this->warningDays($pack, $company);

                if ($window !== null && $due <= $today->addDays($window)->toDateString()) {
                    $type = 'deadline.due_soon';
                }
            }

            if ($type === null) {
                return $none;
            }

            $shownDue = Jalali::toPersianDigits((string) Jalali::date($deadline->due_date));
            $overdue = $type === 'deadline.overdue';
            $title = $overdue ? 'مهلت قانونی گذشته است' : 'مهلت قانونی نزدیک است';
            $body = 'مهلت «'.$deadline->label_fa.'» با سررسید '.$shownDue.($overdue
                ? ' گذشته و هنوز تکمیل نشده است. جریمه بر اساس قواعد تأییدنشده محاسبه نمی‌شود.'
                : ' نزدیک است.');

            $sent = $this->notifications->notifyPermission(
                $company,
                'deadlines.view',
                $type,
                $title,
                $body,
                'deadline:'.$deadline->id.':'.($overdue ? 'overdue' : 'due_soon').':'.$deadline->due_date->format('Ymd'),
                [
                    'deadline_id' => $deadline->id,
                    'kind' => $deadline->kind,
                    'due_date' => $due,
                    'status' => $deadline->status,
                ],
                $deadline,
                true,
                $actor,
            );

            $this->audit('deadline.notified', $deadline, [
                'deadline_id' => $deadline->id,
                'type' => $type,
                'recipient_count' => $sent['recipient_count'],
                'created_count' => $sent['created_count'],
            ]);

            return ['type' => $type, 'recipient_count' => $sent['recipient_count'], 'created_count' => $sent['created_count']];
        });
    }

    /**
     * @return Collection<int, DeadlineOccurrence>
     */
    public function occurrencesFor(Company $company, User $actor): Collection
    {
        if (! $this->allows($company, $actor, 'deadlines.view')) {
            throw new AuthorizationException(self::VIEW_DENIED_MESSAGE);
        }

        return DeadlineOccurrence::withoutGlobalScopes()
            ->with(['company', 'payPeriod'])
            ->where('company_id', $company->id)
            ->orderBy('status')
            ->orderBy('due_date')
            ->orderBy('id')
            ->get();
    }

    /**
     * Read-only data for the dashboard section.
     *
     * @return array{can_view: bool, can_manage: bool, occurrences: list<DeadlineOccurrence>, unread_notifications: int}
     */
    public function dashboardWidget(?User $user): array
    {
        $company = $user?->company;

        if ($company === null || ! $user->can('deadlines.view')) {
            return ['can_view' => false, 'can_manage' => false, 'occurrences' => [], 'unread_notifications' => 0];
        }

        return [
            'can_view' => true,
            'can_manage' => $user->can('deadlines.manage'),
            'occurrences' => DeadlineOccurrence::withoutGlobalScopes()
                ->with('company')
                ->where('company_id', $company->id)
                ->where('status', 'pending')
                ->orderBy('due_date')
                ->orderBy('id')
                ->limit(3)
                ->get()
                ->all(),
            'unread_notifications' => $this->notifications->unreadCount($user),
        ];
    }

    private function allows(?Company $company, User $actor, string $permission): bool
    {
        return $company !== null
            && $actor->company_id !== null
            && (int) $actor->company_id === (int) $company->id
            && $actor->can($permission);
    }

    private function assertCanManage(?Company $company, User $actor): void
    {
        if (! $this->allows($company, $actor, 'deadlines.manage')) {
            throw new AuthorizationException(self::MANAGE_DENIED_MESSAGE);
        }
    }

    private function assertOwnPeriod(Company $company, PayPeriod $period): void
    {
        if ((int) $period->company_id !== (int) $company->id) {
            throw ValidationException::withMessages(['pay_period_id' => self::UNKNOWN_PERIOD_MESSAGE]);
        }
    }

    private function packFor(Company $company, CarbonInterface $date): ?RulePack
    {
        try {
            return $this->rules->forDate($company, $date);
        } catch (MissingRulePack) {
            return null;
        }
    }

    /** A missing key is null; a present but unusable value is an error. */
    private function days(RulePack $pack, string $key, Company $company): ?int
    {
        try {
            $value = $this->rules->value($pack, $key, $company);
        } catch (MissingRuleValue) {
            return null;
        }

        $unit = $pack->values->firstWhere('key', $key)?->unit;

        if (! is_int($value) || $value < 0 || ! in_array($unit, [null, '', 'days', 'unit'], true)) {
            throw ValidationException::withMessages([
                'rule_pack' => 'مقدار قاعدهٔ مهلت «'.$key.'» باید عدد صحیح نامنفی باشد.',
            ]);
        }

        return $value;
    }

    /** An unusable warning window only disables the due-soon notice. */
    private function warningDays(RulePack $pack, Company $company): ?int
    {
        try {
            return $this->days($pack, 'deadline.warning_days', $company);
        } catch (ValidationException) {
            return null;
        }
    }

    private function label(RulePack $pack, string $kind, Company $company): string
    {
        try {
            $label = $this->rules->value($pack, 'deadline.'.$kind.'.label', $company);
        } catch (MissingRuleValue) {
            $label = null;
        }

        $label = is_string($label) ? trim($label) : '';

        return $label !== '' && mb_strlen($label) <= 120 ? $label : self::GENERIC_LABELS[$kind];
    }

    /**
     * @param  array<string, mixed>  $after
     */
    private function audit(string $action, DeadlineOccurrence $occurrence, array $after): void
    {
        AuditLog::record($action, 'DeadlineOccurrence', $occurrence->id, $occurrence->company_id, null, $after);
    }
}
