<?php

namespace App\Services\People;

use App\Models\AllowanceType;
use App\Models\AuditLog;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class AllowanceTypeService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $companyId, array $data): AllowanceType
    {
        return DB::transaction(function () use ($companyId, $data): AllowanceType {
            $calcType = $data['calc_type'] ?? null;

            if (! is_string($calcType) || ! in_array($calcType, AllowanceType::CALC_TYPES, true)) {
                throw ValidationException::withMessages([
                    'calc_type' => 'نوع محاسبه باید «مبلغی» یا «درصدی» باشد؛ محاسبهٔ فرمولی در این نسخه پشتیبانی نمی‌شود.',
                ]);
            }

            $name = $data['name'] ?? null;

            if (! is_string($name) || trim($name) === '') {
                throw ValidationException::withMessages([
                    'name' => 'نام نوع مزایا الزامی است.',
                ]);
            }

            $code = $data['code'] ?? null;

            if (! is_string($code) || trim($code) === '') {
                throw ValidationException::withMessages([
                    'code' => 'کد نوع مزایا الزامی است.',
                ]);
            }

            $code = trim($code);
            $from = $this->parseDate($data['effective_from'] ?? null);
            $toRaw = $data['effective_to'] ?? null;
            $to = filled($toRaw) ? $this->parseDate($toRaw) : null;

            if ($to !== null && $to->lessThan($from)) {
                throw ValidationException::withMessages([
                    'effective_to' => 'پایان اعتبار نمی‌تواند قبل از شروع آن باشد.',
                ]);
            }

            $taxable = $this->boolValue($data['taxable'] ?? false);
            $insurable = $this->boolValue($data['insurable'] ?? false);
            $sourceNote = $this->normalizeText($data['source_note'] ?? null);

            // Serialize same-code definitions for this company before checking
            // uniqueness and window overlap.
            $siblings = AllowanceType::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->where('code', $code)
                ->lockForUpdate()
                ->get(['id', 'effective_from', 'effective_to']);

            foreach ($siblings as $sibling) {
                if ($sibling->effective_from?->toDateString() === $from->toDateString()) {
                    throw ValidationException::withMessages([
                        'code' => 'این کد در همین تاریخ اعتبار قبلاً ثبت شده است.',
                    ]);
                }
            }

            foreach ($siblings as $sibling) {
                $siblingFrom = $sibling->effective_from->toImmutable()->startOfDay();
                $siblingTo = $sibling->effective_to?->toImmutable()->startOfDay();
                $overlaps = ($to === null || $siblingFrom->lessThanOrEqualTo($to))
                    && ($siblingTo === null || $siblingTo->greaterThanOrEqualTo($from));

                if ($overlaps) {
                    throw ValidationException::withMessages([
                        'effective_from' => 'بازهٔ اعتبار این کد با نسخهٔ دیگری از همین کد هم‌پوشانی دارد.',
                    ]);
                }
            }

            if ($taxable && ($sourceNote === null || trim($sourceNote) === '')) {
                throw ValidationException::withMessages([
                    'source_note' => 'برای نوع مزایای مشمول مالیات، منبع یا یادداشت مستند را ثبت کنید.',
                ]);
            }

            $type = AllowanceType::create([
                'company_id' => $companyId,
                'code' => $code,
                'name' => $name,
                'calc_type' => $calcType,
                'taxable' => $taxable,
                'insurable' => $insurable,
                'effective_from' => $from->toDateString(),
                'effective_to' => $to?->toDateString(),
                'source_note' => $sourceNote,
            ]);

            AuditLog::record(
                action: 'allowance_type.created',
                entityType: AllowanceType::class,
                entityId: $type->id,
                companyId: $type->company_id,
                after: $this->createAuditPayload($type),
            );

            return $type;
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(AllowanceType $allowanceType, array $data): AllowanceType
    {
        return DB::transaction(function () use ($allowanceType, $data): AllowanceType {
            $locked = AllowanceType::withoutGlobalScopes()
                ->where('company_id', $allowanceType->company_id)
                ->whereKey($allowanceType->id)
                ->lockForUpdate()
                ->firstOrFail();

            $before = $this->updateAuditPayload($locked);

            $name = array_key_exists('name', $data) ? $data['name'] : $locked->name;

            if (! is_string($name) || trim($name) === '') {
                throw ValidationException::withMessages([
                    'name' => 'نام نوع مزایا الزامی است.',
                ]);
            }

            $taxable = array_key_exists('taxable', $data)
                ? $this->boolValue($data['taxable'])
                : (bool) $locked->taxable;
            $insurable = array_key_exists('insurable', $data)
                ? $this->boolValue($data['insurable'])
                : (bool) $locked->insurable;
            $sourceNote = array_key_exists('source_note', $data)
                ? $this->normalizeText($data['source_note'])
                : $locked->source_note;

            if ($locked->isReferenced()) {
                $errors = [];

                if ($taxable !== (bool) $locked->taxable) {
                    $errors['taxable'] = 'پس از ثبت مقدار مزایا برای این نوع، وضعیت مشمول مالیات و بیمه قابل تغییر نیست؛ برای تغییر، نوع مزایای جدید تعریف کنید.';
                }

                if ($insurable !== (bool) $locked->insurable) {
                    $errors['insurable'] = 'پس از ثبت مقدار مزایا برای این نوع، وضعیت مشمول مالیات و بیمه قابل تغییر نیست؛ برای تغییر، نوع مزایای جدید تعریف کنید.';
                }

                if ($errors !== []) {
                    throw ValidationException::withMessages($errors);
                }
            }

            if ($taxable && ($sourceNote === null || trim($sourceNote) === '')) {
                throw ValidationException::withMessages([
                    'source_note' => 'برای نوع مزایای مشمول مالیات، منبع یا یادداشت مستند را ثبت کنید.',
                ]);
            }

            $locked->fill([
                'name' => $name,
                'taxable' => $taxable,
                'insurable' => $insurable,
                'source_note' => $sourceNote,
            ])->save();

            AuditLog::record(
                action: 'allowance_type.updated',
                entityType: AllowanceType::class,
                entityId: $locked->id,
                companyId: $locked->company_id,
                before: $before,
                after: $this->updateAuditPayload($locked),
            );

            return $locked;
        });
    }

    private function parseDate(mixed $value): CarbonImmutable
    {
        if (! is_string($value) || trim($value) === '') {
            throw ValidationException::withMessages([
                'effective_from' => 'تاریخ شروع اعتبار الزامی است.',
            ]);
        }

        return CarbonImmutable::parse($value)->startOfDay();
    }

    private function boolValue(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOLEAN);
    }

    private function normalizeText(mixed $value): ?string
    {
        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        return $value;
    }

    /**
     * @return array<string, mixed>
     */
    private function createAuditPayload(AllowanceType $type): array
    {
        return [
            'code' => $type->code,
            'name' => $type->name,
            'calc_type' => $type->calc_type,
            'taxable' => (bool) $type->taxable,
            'insurable' => (bool) $type->insurable,
            'effective_from' => $type->effective_from?->toDateString(),
            'effective_to' => $type->effective_to?->toDateString(),
            'source_note' => $type->source_note,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function updateAuditPayload(AllowanceType $type): array
    {
        return [
            'name' => $type->name,
            'taxable' => (bool) $type->taxable,
            'insurable' => (bool) $type->insurable,
            'source_note' => $type->source_note,
        ];
    }
}
