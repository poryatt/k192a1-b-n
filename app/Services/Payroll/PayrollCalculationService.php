<?php

namespace App\Services\Payroll;

use App\DTO\Payroll\PayrollCalculationInput;
use App\DTO\Payroll\PayrollCalculationResult;
use App\DTO\Payroll\PayrollLineResult;
use App\Exceptions\Payroll\InvalidPayrollTransition;
use App\Exceptions\Rules\AmbiguousRulePack;
use App\Exceptions\Rules\MissingRulePack;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\PayPeriod;
use App\Models\PayrollBasisConfirmation;
use App\Models\PayrollItem;
use App\Models\PayrollItemLine;
use App\Models\PayrollRun;
use App\Models\RulePack;
use App\Models\User;
use App\Services\Payroll\Calculation\PayrollCalculator;
use App\Services\Rules\RulePackResolver;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

/**
 * Atomic persisted calculation of one synthetic payroll run.
 *
 * The service composes the deterministic input assembler and pure calculator,
 * persists items/lines/snapshots/checksums, updates the run checksum and emits
 * the allowlisted audit event in the same transaction.
 */
class PayrollCalculationService
{
    private const MANAGE_FORBIDDEN_MESSAGE = 'اجازهٔ مدیریت دورهٔ حقوق را ندارید.';

    private const BASIS_MISSING_MESSAGE = 'تأیید مبنا با دوره یا بستهٔ قواعد هم‌خوانی ندارد.';

    private const RUN_HAS_ITEMS_MESSAGE = 'پیش‌نویس دورهٔ حقوق دارای اقلام محاسبه‌شده است و قابل بازمحاسبه نیست.';

    public const RUN_CHECKSUM_MISMATCH_MESSAGE = 'اثر انگشت دورهٔ حقوق با محتوا هم‌خوانی ندارد.';

    public function __construct(
        private readonly PayrollInputAssembler $assembler,
        private readonly PayrollCalculator $calculator,
        private readonly BasisService $basisService,
        private readonly RulePackResolver $rulePackResolver,
    ) {}

    public function calculate(PayrollRun $run, User $actor): PayrollRun
    {
        return DB::transaction(function () use ($run, $actor): PayrollRun {
            /** @var PayrollRun $locked */
            $locked = PayrollRun::withoutGlobalScopes()
                ->whereKey($run->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $actor->company_id === null
                || (int) $actor->company_id !== (int) $locked->company_id
                || ! $actor->can('payroll.manage')
            ) {
                throw new AuthorizationException(self::MANAGE_FORBIDDEN_MESSAGE);
            }

            if (! in_array($locked->status, ['draft', 'preflight_failed'], true)) {
                throw InvalidPayrollTransition::forStatus((string) $locked->status, 'calculated');
            }

            $company = Company::withoutGlobalScopes()->findOrFail($locked->company_id);
            $period = PayPeriod::withoutGlobalScopes()
                ->where('company_id', $locked->company_id)
                ->lockForUpdate()
                ->findOrFail($locked->pay_period_id);

            $hasItems = PayrollItem::withoutGlobalScopes()
                ->where('payroll_run_id', $locked->id)
                ->exists();

            if ($hasItems) {
                throw ValidationException::withMessages(['run' => self::RUN_HAS_ITEMS_MESSAGE]);
            }

            $basis = $this->basisService->current($company, $period);

            if ($basis === null) {
                throw ValidationException::withMessages(['basis' => self::BASIS_MISSING_MESSAGE]);
            }

            $pack = $this->resolvePack($company, $period, $locked);

            $assembled = $this->assembler->assemble($company, $period, $pack, $basis);
            $calculationVersion = max(1, (int) ($locked->version ?? 1));
            $itemChecksums = [];
            $itemCount = 0;
            $lineCount = 0;
            $totalGross = 0;
            $totalDeduction = 0;
            $totalStatutory = 0;
            $totalNet = 0;
            $totalEmployerCost = 0;

            /** @var PayrollCalculationInput $input */
            foreach ($assembled['inputs'] as $input) {
                $result = $this->calculator->calculate($input, $pack);
                $contractId = (int) ($input->basis['contract_id'] ?? 0);

                $item = new PayrollItem([
                    'payroll_run_id' => $locked->id,
                    'employee_id' => $input->employeeId,
                    'contract_id' => $contractId,
                    'gross_rial' => $result->grossRial,
                    'deduction_rial' => $result->deductionRial,
                    'net_rial' => $result->netRial,
                    'employer_cost_rial' => $result->employerCostRial,
                    'snapshot' => [
                        'totals' => [
                            'gross_rial' => $result->grossRial,
                            'deduction_rial' => $result->deductionRial,
                            'statutory_rial' => $result->statutoryRial,
                            'employer_cost_rial' => $result->employerCostRial,
                            'net_rial' => $result->netRial,
                        ],
                        'inputs' => $input->basis,
                    ],
                ]);
                $item->forceFill(['checksum' => $result->checksum]);
                $item->save();

                foreach ($result->lines as $line) {
                    $itemLine = new PayrollItemLine([
                        'payroll_item_id' => $item->id,
                        'rule_key' => $line->ruleKey,
                        'category' => $line->category,
                        'amount_rial' => $line->amountRial,
                        'basis' => $line->basis,
                        'rule_value_id' => $line->ruleValueId,
                        'sort_order' => $line->sortOrder,
                    ]);
                    $itemLine->save();
                    $lineCount++;
                }

                $itemChecksums[] = [
                    'employee_id' => $input->employeeId,
                    'checksum' => $result->checksum,
                ];
                $itemCount++;
                $totalGross += $result->grossRial;
                $totalDeduction += $result->deductionRial;
                $totalStatutory += $result->statutoryRial;
                $totalNet += $result->netRial;
                $totalEmployerCost += $result->employerCostRial;
            }

            $runChecksum = $this->runChecksum(
                $locked,
                $calculationVersion,
                (string) $pack->checksum,
                (int) $basis->id,
                (string) $basis->checksum,
                $itemChecksums,
            );

            $newVersion = $calculationVersion + 1;
            $locked->forceFill([
                'status' => 'calculated',
                'calculated_at' => now(),
                'checksum' => $runChecksum,
                'version' => $newVersion,
            ]);
            $locked->save();

            AuditLog::record(
                'payroll.run_calculated',
                PayrollRun::class,
                $locked->id,
                $company->id,
                null,
                [
                    'run_id' => $locked->id,
                    'run_no' => $locked->run_no === null ? null : (int) $locked->run_no,
                    'version' => $newVersion,
                    'status' => 'calculated',
                    'checksum' => $runChecksum,
                    'item_count' => $itemCount,
                    'line_count' => $lineCount,
                    'rule_pack_checksum' => (string) $pack->checksum,
                    'basis_checksum' => (string) $basis->checksum,
                    'total_gross_rial' => $totalGross,
                    'total_deduction_rial' => $totalDeduction,
                    'total_statutory_rial' => $totalStatutory,
                    'total_net_rial' => $totalNet,
                    'total_employer_cost_rial' => $totalEmployerCost,
                ],
            );

            return $locked;
        });
    }

    /**
     * Verify that a persisted run's checksum still matches its frozen content.
     *
     * The checksum records the calculation version (the version held before
     * the calculation transition incremented it). By the time lock runs the
     * row has passed through review (+1) and approve (+1), so the content
     * version is three less than the current row version.
     */
    public function assertStoredChecksumMatches(PayrollRun $run, Company $company, PayPeriod $period): void
    {
        $stored = $run->checksum;

        if (
            (int) $run->company_id !== (int) $company->id
            || (int) $run->pay_period_id !== (int) $period->id
            || ! is_string($stored)
            || preg_match('/^[0-9a-f]{64}$/', $stored) !== 1
        ) {
            throw ValidationException::withMessages(['run' => self::RUN_CHECKSUM_MISMATCH_MESSAGE]);
        }

        $calculationVersion = (int) $run->version - 3;

        if ($calculationVersion < 1) {
            throw ValidationException::withMessages(['run' => self::RUN_CHECKSUM_MISMATCH_MESSAGE]);
        }

        try {
            $pack = RulePack::query()
                ->whereKey($run->rule_pack_id)
                ->where(function ($query) use ($company): void {
                    $query->whereNull('company_id')
                        ->orWhere('company_id', $company->id);
                })
                ->first();

            if ($pack === null || ! is_string($pack->checksum)) {
                throw new InvalidArgumentException('Rule pack is missing.');
            }

            $items = PayrollItem::withoutGlobalScopes()
                ->where('payroll_run_id', $run->id)
                ->orderBy('employee_id')
                ->get();

            $itemChecksums = [];
            $meta = null;

            foreach ($items as $item) {
                $snapshot = $item->snapshot;

                if (! is_array($snapshot)) {
                    throw new InvalidArgumentException('Item snapshot is invalid.');
                }

                $inputs = $snapshot['inputs'] ?? null;
                $totals = $snapshot['totals'] ?? null;

                if (! is_array($inputs) || ! is_array($totals)) {
                    throw new InvalidArgumentException('Item snapshot shape is invalid.');
                }

                $basisConfirmationId = $inputs['basis_confirmation_id'] ?? null;
                $basisChecksum = $inputs['basis_checksum'] ?? null;
                $rulePackChecksum = $inputs['rule_pack_checksum'] ?? null;

                if (
                    ! is_int($basisConfirmationId) || $basisConfirmationId <= 0
                    || ! is_string($basisChecksum) || $basisChecksum === ''
                    || ! is_string($rulePackChecksum) || $rulePackChecksum === ''
                    || (int) ($inputs['rule_pack_id'] ?? 0) !== (int) $run->rule_pack_id
                    || ! hash_equals((string) $pack->checksum, $rulePackChecksum)
                ) {
                    throw new InvalidArgumentException('Item basis metadata is invalid.');
                }

                $currentMeta = [$basisConfirmationId, $basisChecksum, $rulePackChecksum];

                if ($meta === null) {
                    $meta = $currentMeta;
                    $basisRow = PayrollBasisConfirmation::withoutGlobalScopes()
                        ->whereKey($basisConfirmationId)
                        ->where('company_id', $company->id)
                        ->where('pay_period_id', $period->id)
                        ->first();

                    if (
                        $basisRow === null
                        || (int) $basisRow->rule_pack_id !== (int) $run->rule_pack_id
                        || ! is_string($basisRow->checksum)
                        || ! hash_equals((string) $basisRow->checksum, $basisChecksum)
                    ) {
                        throw new InvalidArgumentException('Basis confirmation metadata is invalid.');
                    }
                } elseif ($meta !== $currentMeta) {
                    throw new InvalidArgumentException('Item basis metadata differs.');
                }

                $lineResults = [];

                $lines = PayrollItemLine::withoutGlobalScopes()
                    ->where('payroll_item_id', $item->id)
                    ->orderBy('id')
                    ->get();

                foreach ($lines as $line) {
                    if (! in_array($line->category, PayrollItemLine::CATEGORIES, true)) {
                        throw new InvalidArgumentException('Line category is invalid.');
                    }

                    $lineResults[] = new PayrollLineResult(
                        ruleKey: (string) $line->rule_key,
                        category: (string) $line->category,
                        amountRial: (int) $line->amount_rial,
                        basis: is_array($line->basis) ? $line->basis : [],
                        ruleValueId: $line->rule_value_id === null ? null : (int) $line->rule_value_id,
                        sortOrder: (int) $line->sort_order,
                    );
                }

                $result = PayrollCalculationResult::fromLines(
                    (int) $item->employee_id,
                    $lineResults,
                    (int) $run->rule_pack_id,
                    $inputs,
                );

                if (
                    ! is_string($item->checksum)
                    || ! hash_equals($item->checksum, $result->checksum)
                    || (int) $item->gross_rial !== $result->grossRial
                    || (int) $item->deduction_rial !== $result->deductionRial
                    || (int) $item->net_rial !== $result->netRial
                    || (int) $item->employer_cost_rial !== $result->employerCostRial
                    || ($totals['gross_rial'] ?? null) !== $result->grossRial
                    || ($totals['deduction_rial'] ?? null) !== $result->deductionRial
                    || ($totals['statutory_rial'] ?? null) !== $result->statutoryRial
                    || ($totals['employer_cost_rial'] ?? null) !== $result->employerCostRial
                    || ($totals['net_rial'] ?? null) !== $result->netRial
                ) {
                    throw new InvalidArgumentException('Item content does not match its checksum.');
                }

                $itemChecksums[] = [
                    'employee_id' => (int) $item->employee_id,
                    'checksum' => $item->checksum,
                ];
            }

            if ($meta === null) {
                $basis = $this->basisService->current($company, $period);

                if (
                    $basis === null
                    || (int) $basis->rule_pack_id !== (int) $run->rule_pack_id
                    || ! is_string($basis->checksum)
                    || $basis->checksum === ''
                ) {
                    throw new InvalidArgumentException('Basis confirmation is missing.');
                }

                $basisConfirmationId = (int) $basis->id;
                $basisChecksum = (string) $basis->checksum;
                $rulePackChecksum = (string) $pack->checksum;
            } else {
                [$basisConfirmationId, $basisChecksum, $rulePackChecksum] = $meta;
            }

            $expected = $this->runChecksum(
                $run,
                $calculationVersion,
                $rulePackChecksum,
                $basisConfirmationId,
                $basisChecksum,
                $itemChecksums,
            );

            if (! hash_equals($expected, $stored)) {
                throw new InvalidArgumentException('Run checksum does not match.');
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw ValidationException::withMessages(['run' => self::RUN_CHECKSUM_MISMATCH_MESSAGE]);
        }
    }

    /**
     * Canonical run checksum over immutable calculation content.
     *
     * @param  list<array{employee_id: int, checksum: string}>  $items
     */
    public function runChecksum(
        PayrollRun $run,
        int $version,
        string $rulePackChecksum,
        int $basisConfirmationId,
        string $basisChecksum,
        array $items,
    ): string {
        usort(
            $items,
            static fn (array $a, array $b): int => [$a['employee_id'], $a['checksum']]
                <=> [$b['employee_id'], $b['checksum']],
        );

        $payload = $this->canonicalize([
            'run_no' => $run->run_no === null ? null : (int) $run->run_no,
            'version' => $version,
            'pay_period_id' => (int) $run->pay_period_id,
            'rule_pack_id' => (int) $run->rule_pack_id,
            'rule_pack_checksum' => $rulePackChecksum,
            'basis_confirmation_id' => $basisConfirmationId,
            'basis_checksum' => $basisChecksum,
            'items' => array_map(
                static fn (array $item): array => [
                    'employee_id' => (int) $item['employee_id'],
                    'checksum' => (string) $item['checksum'],
                ],
                $items,
            ),
        ]);

        return hash(
            'sha256',
            json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR),
        );
    }

    private function resolvePack(Company $company, PayPeriod $period, PayrollRun $run): RulePack
    {
        try {
            $pack = $this->rulePackResolver->forDate($company, $period->end_date);
        } catch (MissingRulePack|AmbiguousRulePack $exception) {
            throw ValidationException::withMessages(['rule_pack' => $exception->getMessage()]);
        } catch (ValidationException $exception) {
            $first = collect($exception->errors())->flatten()->first();

            throw ValidationException::withMessages([
                'rule_pack' => is_string($first) && $first !== '' ? $first : $exception->getMessage(),
            ]);
        }

        if ((int) $pack->id !== (int) $run->rule_pack_id) {
            throw ValidationException::withMessages(['rule_pack' => self::BASIS_MISSING_MESSAGE]);
        }

        return $pack;
    }

    private function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map($this->canonicalize(...), $value);
        }

        ksort($value);

        return array_map($this->canonicalize(...), $value);
    }
}
