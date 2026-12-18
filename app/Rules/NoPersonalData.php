<?php

namespace App\Rules;

use App\Support\PersonalData;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Rejects text that looks like a CPF, phone number, e-mail or car plate. */
class NoPersonalData implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $reason = PersonalData::check(is_string($value) ? $value : null);
        if ($reason !== null) {
            $fail("Este texto $reason. Não escreva dados pessoais: descreva o lugar, não as pessoas.");
        }
    }
}
