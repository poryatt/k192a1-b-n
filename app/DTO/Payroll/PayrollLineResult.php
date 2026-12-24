<?php

namespace App\DTO\Payroll;

/**
 * One calculated line. Amounts are integer Rial, never floats.
 */
final class PayrollLineResult
{
    /**
     * @param  array<string, mixed>  $basis
     */
    public function __construct(
        public readonly string $ruleKey,
        public readonly string $category,
        public readonly int $amountRial,
        public readonly array $basis,
        public readonly ?int $ruleValueId,
        public readonly int $sortOrder,
    ) {}

    /**
     * Canonical, order-independent representation used by the run checksum.
     *
     * @return array{0: int, 1: string, 2: string, 3: int, 4: mixed, 5: int|null}
     */
    public function canonical(): array
    {
        return [
            $this->sortOrder,
            $this->ruleKey,
            $this->category,
            $this->amountRial,
            self::canonicalize($this->basis),
            $this->ruleValueId,
        ];
    }

    private static function canonicalize(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(self::canonicalize(...), $value);
        }

        ksort($value);

        return array_map(self::canonicalize(...), $value);
    }
}
