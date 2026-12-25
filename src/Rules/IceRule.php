<?php

namespace LagrichMohamed\MoroccoBusinessKit\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;
use LagrichMohamed\MoroccoBusinessKit\Ice;

class IceRule implements ValidationRule
{
    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (Ice::tryFrom($value)) {
            return;
        }

        $fail('morocco-business-kit::validation.ice')->translate();
    }
}
