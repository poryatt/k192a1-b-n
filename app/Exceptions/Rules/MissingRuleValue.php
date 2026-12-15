<?php

namespace App\Exceptions\Rules;

use App\Models\RulePack;
use RuntimeException;

final class MissingRuleValue extends RuntimeException
{
    public static function forKey(string $key, RulePack $pack): self
    {
        return new self("کلید «{$key}» در بستهٔ قواعد «{$pack->title_fa}» تعریف نشده است.");
    }
}
