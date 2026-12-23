<?php

namespace App\Services\Rules;

use App\Models\AuditLog;
use App\Models\RulePack;
use App\Models\RuleValue;
use App\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Owns the draft -> approved/retired lifecycle invariants for rule packs.
 *
 * The database schema cannot enforce scoped uniqueness for null company_id or
 * effective-date overlap, so every write path goes through this registry.
 */
class RulePackRegistry
{
    private const DUPLICATE_CODE_MESSAGE = 'برای این کد و تاریخ شروع، بستهٔ قواعد دیگری در همین دامنه ثبت شده است.';

    private const OVERLAP_MESSAGE = 'بازهٔ اعتبار این بستهٔ قواعد با بستهٔ دیگری در همین دامنه هم‌پوشانی دارد.';

    private const PROVENANCE_MESSAGE = 'برای بستهٔ قواعد غیرساختگی، ثبت منبع یا یادداشت مستند الزامی است.';

    private const REVERSED_DATES_MESSAGE = 'پایان اعتبار نمی‌تواند قبل از شروع آن باشد.';

    private const DRAFT_EDIT_MESSAGE = 'فقط بستهٔ قواعد پیش‌نویس قابل ویرایش است.';

    private const DRAFT_DELETE_MESSAGE = 'فقط پیش‌نویس بستهٔ قواعد قابل حذف است.';

    private const DRAFT_APPROVE_MESSAGE = 'فقط بستهٔ قواعد پیش‌نویس قابل تأیید است.';

    private const SYNTHETIC_REJECT_MESSAGE = 'بستهٔ قواعد ساختگی در محیط غیرنمونه‌ای قابل تأیید نیست.';

    private const SOD_MESSAGE = 'پیشنهاددهنده یا ویرایشگر بسته نمی‌تواند همان بسته را تأیید کند.';

    private const DUPLICATE_VALUE_MESSAGE = 'کلیدی با این نام در این بستهٔ قواعد قبلاً ثبت شده است.';

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $values
     */
    public function create(array $attributes, array $values = []): RulePack
    {
        $metadata = $this->normalizeCandidate($attributes);

        return DB::transaction(function () use ($metadata, $values): RulePack {
            $this->assertNoConflicts($metadata);

            $pack = RulePack::create(array_merge($metadata, ['status' => 'draft']));

            foreach ($values as $index => $row) {
                $this->createValue($pack, $row, $index);
            }

            $pack->recalculateChecksum();
            $pack->refresh();

            $this->audit('rule_pack.created', $pack, null, $this->auditFields($pack));

            return $pack;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>|null  $values
     */
    public function update(RulePack $pack, array $attributes, ?array $values = null): RulePack
    {
        return DB::transaction(function () use ($pack, $attributes, $values): RulePack {
            $pack->refresh();
            $this->assertDraftEditable($pack);

            $before = $this->auditFields($pack);
            $whitelisted = Arr::only($attributes, [
                'code',
                'title_fa',
                'effective_from',
                'effective_to',
                'is_synthetic',
                'source_note',
            ]);

            $candidate = array_merge([
                'company_id' => $pack->company_id,
                'code' => $pack->code,
                'title_fa' => $pack->title_fa,
                'effective_from' => $pack->effective_from?->format('Y-m-d'),
                'effective_to' => $pack->effective_to?->format('Y-m-d'),
                'is_synthetic' => (bool) $pack->is_synthetic,
                'source_note' => $pack->source_note,
            ], $whitelisted);

            $clean = $this->normalizeCandidate($candidate);
            $this->assertNoConflicts($clean, (int) $pack->id);

            $changes = [];

            foreach (['code', 'title_fa', 'effective_from', 'effective_to', 'is_synthetic', 'source_note'] as $field) {
                if (array_key_exists($field, $whitelisted)) {
                    $changes[$field] = $clean[$field];
                }
            }

            $pack->fill($changes);
            $pack->save();

            if ($values !== null) {
                $pack->values()->delete();

                foreach ($values as $index => $row) {
                    $this->createValue($pack, $row, $index);
                }
            }

            $pack->recalculateChecksum();
            $pack->refresh();

            $this->audit('rule_pack.updated', $pack, $before, $this->auditFields($pack));

            return $pack;
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function addValue(RulePack $pack, array $attributes): RuleValue
    {
        return DB::transaction(function () use ($pack, $attributes): RuleValue {
            $pack->refresh();
            $this->assertDraftEditable($pack);

            $key = isset($attributes['key']) ? trim((string) $attributes['key']) : '';

            if ($key !== '' && $pack->values()->where('key', $key)->exists()) {
                throw ValidationException::withMessages([
                    'key' => self::DUPLICATE_VALUE_MESSAGE,
                ]);
            }

            $before = $this->auditFields($pack);
            $value = $this->createValue($pack, $attributes);
            $pack->recalculateChecksum();
            $pack->refresh();

            $this->audit('rule_pack.updated', $pack, $before, $this->auditFields($pack));

            return $value->refresh();
        });
    }

    public function deleteDraft(RulePack $pack): void
    {
        DB::transaction(function () use ($pack): void {
            $pack->refresh();

            if ($pack->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => self::DRAFT_DELETE_MESSAGE,
                ]);
            }

            $before = $this->auditFields($pack);
            $this->audit('rule_pack.deleted', $pack, $before, null);
            $pack->delete();
        });
    }

    public function approve(
        RulePack $pack,
        User $actor,
        ?string $approvalReference = null,
        ?CarbonInterface $approvedAt = null,
    ): RulePack {
        $this->assertCanApprove($pack, $actor);

        return DB::transaction(function () use ($pack, $actor, $approvalReference, $approvedAt): RulePack {
            $pack->refresh();
            $this->assertCanApprove($pack, $actor);

            if ($pack->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => self::DRAFT_APPROVE_MESSAGE,
                ]);
            }

            if ($pack->is_synthetic && ! app()->environment(['local', 'testing'])) {
                throw ValidationException::withMessages([
                    'is_synthetic' => self::SYNTHETIC_REJECT_MESSAGE,
                ]);
            }

            $this->assertSegregationOfDuties($pack, $actor);

            $candidate = $this->normalizeCandidate([
                'company_id' => $pack->company_id,
                'code' => $pack->code,
                'title_fa' => $pack->title_fa,
                'effective_from' => $pack->effective_from?->format('Y-m-d'),
                'effective_to' => $pack->effective_to?->format('Y-m-d'),
                'is_synthetic' => (bool) $pack->is_synthetic,
                'source_note' => $pack->source_note,
            ]);

            $this->assertNoConflicts($candidate, (int) $pack->id);
            $pack->assertChecksumValid();

            $before = $this->auditFields($pack);
            $reference = is_string($approvalReference) && trim($approvalReference) !== ''
                ? trim($approvalReference)
                : null;

            $pack->forceFill([
                'status' => 'approved',
                'approved_by_name' => $actor->name,
                'approved_at' => $approvedAt ?? now(),
                'approval_reference' => $reference,
            ]);

            $pack->forceFill([
                'checksum' => $pack->calculateChecksum($pack->values()->orderBy('key')->get()),
            ]);
            $pack->save();
            $pack->refresh();

            $this->audit('rule_pack.approved', $pack, $before, $this->auditFields($pack));

            return $pack->load('values');
        });
    }

    public function activateSynthetic(RulePack $pack): RulePack
    {
        return DB::transaction(function () use ($pack): RulePack {
            $pack->refresh();

            if (! app()->environment(['local', 'testing'])) {
                throw ValidationException::withMessages([
                    'is_synthetic' => self::SYNTHETIC_REJECT_MESSAGE,
                ]);
            }

            if (! $pack->is_synthetic) {
                throw ValidationException::withMessages([
                    'is_synthetic' => 'فقط بستهٔ قواعد ساختگی قابل فعال‌سازی در محیط نمونه است.',
                ]);
            }

            if ($pack->status !== 'draft') {
                throw ValidationException::withMessages([
                    'status' => self::DRAFT_APPROVE_MESSAGE,
                ]);
            }

            $before = $this->auditFields($pack);

            $pack->forceFill([
                'status' => 'approved',
                'approved_by_name' => 'دادهٔ ساختگی نمونه',
                'approved_at' => now(),
                'approval_reference' => 'synthetic-fixture',
            ]);

            $pack->forceFill([
                'checksum' => $pack->calculateChecksum($pack->values()->orderBy('key')->get()),
            ]);
            $pack->save();
            $pack->refresh();

            $this->audit(
                'rule_pack.approved',
                $pack,
                $before,
                $this->auditFields($pack),
                'synthetic_fixture',
            );

            return $pack->load('values');
        });
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createValue(RulePack $pack, array $attributes, ?int $index = null): RuleValue
    {
        $clean = Arr::only($attributes, [
            'key',
            'value_type',
            'value_int',
            'value_decimal',
            'value_bool',
            'value_text',
            'unit',
            'source_reference',
        ]);

        if (isset($clean['key']) && is_string($clean['key'])) {
            $clean['key'] = trim($clean['key']);
        }

        foreach (['unit', 'source_reference'] as $field) {
            if (array_key_exists($field, $clean)) {
                if ($clean[$field] === null) {
                    continue;
                }

                $trimmed = trim((string) $clean[$field]);
                $clean[$field] = $trimmed === '' ? null : $trimmed;
            }
        }

        if (isset($clean['key']) && $clean['key'] !== '' && $pack->values()->where('key', $clean['key'])->exists()) {
            $field = $index === null ? 'key' : "values.$index.key";

            throw ValidationException::withMessages([
                $field => self::DUPLICATE_VALUE_MESSAGE,
            ]);
        }

        return $pack->values()->create($clean);
    }

    private function assertDraftEditable(RulePack $pack): void
    {
        if ($pack->status !== 'draft') {
            throw ValidationException::withMessages([
                'status' => self::DRAFT_EDIT_MESSAGE,
            ]);
        }
    }

    private function assertCanApprove(RulePack $pack, User $actor): void
    {
        if (! $actor->can('rules.approve')) {
            throw new AuthorizationException('اجازهٔ تأیید بستهٔ قواعد را ندارید.');
        }

        if (
            $actor->company_id === null
            || $pack->company_id === null
            || (int) $pack->company_id !== (int) $actor->company_id
        ) {
            throw new AuthorizationException('دسترسی به بستهٔ قواعد این شرکت مجاز نیست.');
        }
    }

    private function assertSegregationOfDuties(RulePack $pack, User $actor): void
    {
        $exists = AuditLog::query()
            ->where('company_id', $pack->company_id)
            ->where('entity_type', RulePack::class)
            ->where('entity_id', $pack->id)
            ->whereIn('action', ['rule_pack.created', 'rule_pack.updated'])
            ->where('user_id', $actor->id)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'approval' => self::SOD_MESSAGE,
            ]);
        }
    }

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function normalizeCandidate(array $attributes): array
    {
        $code = strtolower(trim((string) ($attributes['code'] ?? '')));

        if ($code === '') {
            throw ValidationException::withMessages([
                'code' => 'کد بستهٔ قواعد الزامی است.',
            ]);
        }

        if (mb_strlen($code) > 64) {
            throw ValidationException::withMessages([
                'code' => 'کد بستهٔ قواعد حداکثر ۶۴ نویسه است.',
            ]);
        }

        $title = trim((string) ($attributes['title_fa'] ?? ''));

        if ($title === '') {
            throw ValidationException::withMessages([
                'title_fa' => 'عنوان بستهٔ قواعد الزامی است.',
            ]);
        }

        if (mb_strlen($title) > 191) {
            throw ValidationException::withMessages([
                'title_fa' => 'عنوان بستهٔ قواعد حداکثر ۱۹۱ نویسه است.',
            ]);
        }

        $effectiveFrom = $this->parseDateAttribute($attributes['effective_from'] ?? null, 'effective_from');

        if ($effectiveFrom === null) {
            throw ValidationException::withMessages([
                'effective_from' => 'تاریخ شروع اعتبار الزامی است.',
            ]);
        }

        $effectiveTo = $this->parseDateAttribute($attributes['effective_to'] ?? null, 'effective_to');

        if ($effectiveTo !== null && $effectiveTo < $effectiveFrom) {
            throw ValidationException::withMessages([
                'effective_to' => self::REVERSED_DATES_MESSAGE,
            ]);
        }

        $isSynthetic = array_key_exists('is_synthetic', $attributes)
            ? (bool) $attributes['is_synthetic']
            : true;

        $sourceRaw = $attributes['source_note'] ?? null;
        $sourceNote = $sourceRaw === null ? null : trim((string) $sourceRaw);
        $sourceNote = $sourceNote === '' ? null : $sourceNote;

        if (! $isSynthetic && $sourceNote === null) {
            throw ValidationException::withMessages([
                'source_note' => self::PROVENANCE_MESSAGE,
            ]);
        }

        $companyId = $attributes['company_id'] ?? null;

        return [
            'company_id' => $companyId === null ? null : (int) $companyId,
            'code' => $code,
            'title_fa' => $title,
            'effective_from' => $effectiveFrom,
            'effective_to' => $effectiveTo,
            'is_synthetic' => $isSynthetic,
            'source_note' => $sourceNote,
        ];
    }

    private function parseDateAttribute(mixed $value, string $key): ?string
    {
        if ($value === null) {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (! is_string($value)) {
            throw ValidationException::withMessages([
                $key => $this->dateFormatMessage($key),
            ]);
        }

        $trimmed = trim($value);

        if ($trimmed === '') {
            return null;
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed)) {
            throw ValidationException::withMessages([
                $key => $this->dateFormatMessage($key),
            ]);
        }

        try {
            $parsed = CarbonImmutable::createFromFormat('!Y-m-d', $trimmed);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                $key => $this->dateFormatMessage($key),
            ]);
        }

        if (! $parsed instanceof CarbonImmutable || $parsed->format('Y-m-d') !== $trimmed) {
            throw ValidationException::withMessages([
                $key => $this->dateFormatMessage($key),
            ]);
        }

        return $trimmed;
    }

    private function dateFormatMessage(string $key): string
    {
        return $key === 'effective_from'
            ? 'تاریخ شروع اعتبار باید به قالب YYYY-MM-DD باشد.'
            : 'تاریخ پایان اعتبار باید به قالب YYYY-MM-DD باشد.';
    }

    /**
     * @param  array<string, mixed>  $candidate
     */
    private function assertNoConflicts(array $candidate, ?int $ignoreId = null): void
    {
        $companyId = $candidate['company_id'] ?? null;
        $base = RulePack::query()
            ->where('status', '!=', 'retired');

        if ($ignoreId !== null) {
            $base->where('id', '!=', $ignoreId);
        }

        $base->where(function ($query) use ($companyId): void {
            if ($companyId === null) {
                $query->whereNull('company_id');
            } else {
                $query->where('company_id', $companyId);
            }
        });

        $duplicate = (clone $base)
            ->where('code', $candidate['code'])
            ->whereDate('effective_from', $candidate['effective_from'])
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'code' => self::DUPLICATE_CODE_MESSAGE,
            ]);
        }

        $overlap = clone $base;
        $effectiveTo = $candidate['effective_to'] ?? null;

        if ($effectiveTo !== null) {
            $overlap->whereDate('effective_from', '<=', $effectiveTo);
        }

        $overlap->where(function ($query) use ($candidate): void {
            $query->whereNull('effective_to')
                ->orWhereDate('effective_to', '>=', $candidate['effective_from']);
        });

        if ($overlap->exists()) {
            throw ValidationException::withMessages([
                'effective_from' => self::OVERLAP_MESSAGE,
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function auditFields(RulePack $pack): array
    {
        return [
            'checksum' => $pack->checksum,
            'effective_from' => $this->dateString($pack->getAttributes()['effective_from'] ?? null),
            'effective_to' => $this->dateString($pack->getAttributes()['effective_to'] ?? null),
            'is_synthetic' => (bool) $pack->is_synthetic,
            'approval_reference' => $pack->approval_reference,
            'approved_by_name' => $pack->approved_by_name,
        ];
    }

    private function dateString(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            return substr($value, 0, 10);
        }

        return null;
    }

    /**
     * @param  array<string, mixed>|null  $before
     * @param  array<string, mixed>|null  $after
     */
    private function audit(
        string $action,
        RulePack $pack,
        ?array $before,
        ?array $after,
        ?string $reason = null,
    ): void {
        AuditLog::record(
            $action,
            RulePack::class,
            $pack->id === null ? null : (int) $pack->id,
            $pack->company_id === null ? null : (int) $pack->company_id,
            $before,
            $after,
            $reason,
        );
    }
}
