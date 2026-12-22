<?php

namespace App\Services\People;

use App\Models\Contract;
use App\Models\ContractAllowance;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/**
 * Read-only effective-dated compensation view for a contract.
 *
 * Calls without relying on authentication global scopes: every query is
 * explicitly constrained to the contract's company and contract id.
 */
class CompensationResolver
{
    /**
     * @return array{
     *     contract_id: int,
     *     effective_on: string,
     *     base_salary_rial: int,
     *     allowances: list<array{
     *         contract_allowance_id: int,
     *         allowance_type_id: int,
     *         code: string,
     *         name: string,
     *         calc_type: string,
     *         taxable: bool,
     *         insurable: bool,
     *         amount_rial: int|null,
     *         percent: string|null,
     *         effective_from: string,
     *         effective_to: string|null,
     *         source: string
     *     }>
     * }
     */
    public function resolve(Contract $contract, CarbonInterface|string|null $effectiveOn = null): array
    {
        $on = match (true) {
            $effectiveOn === null => CarbonImmutable::now()->startOfDay(),
            $effectiveOn instanceof CarbonInterface => CarbonImmutable::instance($effectiveOn)->startOfDay(),
            default => CarbonImmutable::parse($effectiveOn)->startOfDay(),
        };
        $onDate = $on->toDateString();

        $rows = ContractAllowance::withoutGlobalScopes()
            ->join('allowance_types', function ($join) use ($contract): void {
                $join->on('allowance_types.id', '=', 'contract_allowances.allowance_type_id')
                    ->where('allowance_types.company_id', '=', $contract->company_id);
            })
            ->where('contract_allowances.company_id', $contract->company_id)
            ->where('contract_allowances.contract_id', $contract->id)
            ->whereDate('contract_allowances.effective_from', '<=', $onDate)
            ->where(function ($query) use ($onDate): void {
                $query->whereNull('contract_allowances.effective_to')
                    ->orWhereDate('contract_allowances.effective_to', '>=', $onDate);
            })
            ->whereDate('allowance_types.effective_from', '<=', $onDate)
            ->where(function ($query) use ($onDate): void {
                $query->whereNull('allowance_types.effective_to')
                    ->orWhereDate('allowance_types.effective_to', '>=', $onDate);
            })
            ->orderBy('allowance_types.code')
            ->orderBy('contract_allowances.id')
            ->get([
                'contract_allowances.id as contract_allowance_id',
                'contract_allowances.allowance_type_id as allowance_type_id',
                'allowance_types.code as code',
                'allowance_types.name as name',
                'allowance_types.calc_type as calc_type',
                'allowance_types.taxable as taxable',
                'allowance_types.insurable as insurable',
                'contract_allowances.amount_rial as amount_rial',
                'contract_allowances.percent as percent',
                'contract_allowances.effective_from as effective_from',
                'contract_allowances.effective_to as effective_to',
                'contract_allowances.source as source',
            ]);

        $allowances = [];

        foreach ($rows as $row) {
            $from = $row->effective_from instanceof CarbonInterface
                ? $row->effective_from->toDateString()
                : CarbonImmutable::parse((string) $row->effective_from)->toDateString();
            $to = $row->effective_to === null
                ? null
                : ($row->effective_to instanceof CarbonInterface
                    ? $row->effective_to->toDateString()
                    : CarbonImmutable::parse((string) $row->effective_to)->toDateString());

            $allowances[] = [
                'contract_allowance_id' => (int) $row->contract_allowance_id,
                'allowance_type_id' => (int) $row->allowance_type_id,
                'code' => (string) $row->code,
                'name' => (string) $row->name,
                'calc_type' => (string) $row->calc_type,
                'taxable' => (bool) $row->taxable,
                'insurable' => (bool) $row->insurable,
                'amount_rial' => $row->amount_rial === null ? null : (int) $row->amount_rial,
                'percent' => $row->percent === null ? null : (string) $row->percent,
                'effective_from' => $from,
                'effective_to' => $to,
                'source' => (string) $row->source,
            ];
        }

        return [
            'contract_id' => (int) $contract->id,
            'effective_on' => $onDate,
            'base_salary_rial' => (int) $contract->baseSalaryOn($on),
            'allowances' => $allowances,
        ];
    }
}
