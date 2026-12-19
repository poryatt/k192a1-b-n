<?php

namespace App\Services\People;

use App\Models\AllowanceType;
use App\Models\AuditLog;

final class AllowanceTypeService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(int $companyId, array $data): AllowanceType
    {
        $type = AllowanceType::create($data + ['company_id' => $companyId]);

        AuditLog::record(
            action: 'allowance_type.created',
            entityType: AllowanceType::class,
            entityId: $type->id,
            companyId: $type->company_id,
            after: $type->only(['code', 'name', 'calc_type', 'taxable', 'insurable', 'effective_from', 'effective_to', 'source_note']),
        );

        return $type;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(AllowanceType $allowanceType, array $data): AllowanceType
    {
        $before = $allowanceType->only(['name', 'taxable', 'insurable', 'source_note']);
        $allowanceType->fill([
            'name' => $data['name'],
            'taxable' => (bool) ($data['taxable'] ?? false),
            'insurable' => (bool) ($data['insurable'] ?? false),
            'source_note' => $data['source_note'] ?? null,
        ])->save();

        AuditLog::record(
            action: 'allowance_type.updated',
            entityType: AllowanceType::class,
            entityId: $allowanceType->id,
            companyId: $allowanceType->company_id,
            before: $before,
            after: $allowanceType->only(['name', 'taxable', 'insurable', 'source_note']),
        );

        return $allowanceType;
    }
}
