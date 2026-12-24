<?php

namespace App\Services\Payroll\Calculation;

use App\DTO\Payroll\PayrollCalculationInput;
use App\DTO\Payroll\PayrollCalculationResult;
use App\DTO\Payroll\PayrollLineRequest;
use App\DTO\Payroll\PayrollLineResult;
use App\Exceptions\Payroll\InvalidPayrollRuleValue;
use App\Exceptions\Payroll\PayrollAmountOutOfRange;
use App\Exceptions\Rules\MissingRuleValue;
use App\Exceptions\Rules\SyntheticRulePackNotAllowed;
use App\Models\RulePack;
use App\Models\RuleValue;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use LogicException;

/**
 * Deterministic, database-free payroll calculation.
 *
 * All numbers come from the supplied RulePack or explicit direct amount lines.
 * Arithmetic is performed with bcmath at scale 6 and rounded to integer Rial
 * only at the line boundary, using half-up rounding. The rounding mode is an
 * explicit synthetic candidate pending accountant approval, not a claim of
 * legal correctness; its decision record is owned by W2-PAY-09.
 */
final class PayrollCalculator
{
    /**
     * A single line may not exceed this many Rial. The limit leaves a wide
     * margin below PHP_INT_MAX so sums cannot overflow silently.
     */
    public const MAX_AMOUNT_RIAL = 9 * 1_000_000_000_000_000;

    public function calculate(PayrollCalculationInput $input, RulePack $pack): PayrollCalculationResult
    {
        $this->assertSyntheticAllowed($pack);

        if ((int) $pack->getKey() !== $input->packId) {
            throw new InvalidArgumentException('شناسهٔ بستهٔ قواعد با ورودی محاسبه هم‌خوانی ندارد.');
        }

        if (! $pack->relationLoaded('values')) {
            throw new LogicException('مقادیر بستهٔ قواعد باید پیش از محاسبه بارگذاری شوند.');
        }

        /** @var Collection<string, RuleValue> $values */
        $values = $pack->values->keyBy('key');

        $lines = [];

        foreach ($input->lines as $request) {
            if ($request->directAmountRial !== null) {
                $amount = $this->directAmountFor($request);

                $lines[] = new PayrollLineResult(
                    ruleKey: $request->ruleKey,
                    category: $request->category,
                    amountRial: $amount,
                    basis: $request->basis,
                    ruleValueId: null,
                    sortOrder: $request->sortOrder,
                );

                continue;
            }

            $value = $values->get($request->ruleKey);

            if (! $value instanceof RuleValue) {
                throw MissingRuleValue::forKey($request->ruleKey, $pack);
            }

            $lines[] = new PayrollLineResult(
                ruleKey: $request->ruleKey,
                category: $request->category,
                amountRial: $this->amountFor($value, $request->quantity),
                basis: $request->basis,
                ruleValueId: (int) $value->getKey(),
                sortOrder: $request->sortOrder,
            );
        }

        return PayrollCalculationResult::fromLines(
            $input->employeeId,
            $lines,
            $input->packId,
            $input->basis,
        );
    }

    private function directAmountFor(PayrollLineRequest $request): int
    {
        if ($request->quantity !== '1') {
            throw new InvalidArgumentException('ضریب ردیف مبلغ مستقیم باید «1» باشد.');
        }

        $amount = (int) $request->directAmountRial;

        if ($amount < 0 || $amount > self::MAX_AMOUNT_RIAL) {
            throw PayrollAmountOutOfRange::forAmount((string) $amount);
        }

        return $amount;
    }

    private function amountFor(RuleValue $value, string $quantity): int
    {
        $unit = match ($value->value_type) {
            'int' => (string) $value->value_int,
            'decimal' => (string) $value->value_decimal,
            default => throw InvalidPayrollRuleValue::forType((string) $value->key, (string) $value->value_type),
        };

        if ($unit === '' || ! is_numeric($unit)) {
            throw InvalidPayrollRuleValue::forType((string) $value->key, (string) $value->value_type);
        }

        if (bccomp($unit, '0', 6) < 0) {
            throw PayrollAmountOutOfRange::forAmount($unit);
        }

        // Scale 6 keeps six fractional digits; adding 0.5 and truncating is
        // half-up rounding for non-negative values.
        $scaled = bcmul($unit, $quantity, 6);
        $rounded = bcadd($scaled, '0.5', 0);

        if (bccomp($rounded, (string) self::MAX_AMOUNT_RIAL, 0) > 0) {
            throw PayrollAmountOutOfRange::forAmount($rounded);
        }

        return (int) $rounded;
    }

    private function assertSyntheticAllowed(RulePack $pack): void
    {
        if ($pack->is_synthetic && ! app()->environment(['local', 'testing'])) {
            throw SyntheticRulePackNotAllowed::forPack($pack);
        }
    }
}
