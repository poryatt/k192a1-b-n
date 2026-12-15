<?php

namespace App\Exceptions\Rules;

use App\Models\RulePack;
use RuntimeException;

final class SyntheticRulePackNotAllowed extends RuntimeException
{
    public static function forPack(RulePack $pack): self
    {
        return new self("بستهٔ قواعد «{$pack->title_fa}» ساختگی است و در محیط غیرنمونه‌ای قابل استفاده نیست.");
    }
}
