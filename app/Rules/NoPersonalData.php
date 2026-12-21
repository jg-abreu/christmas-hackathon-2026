<?php

namespace App\Rules;

use App\Support\PersonalData;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Rejects text that looks like a CPF, phone number, e-mail, car plate, social media handle or someone's name. */
class NoPersonalData implements ValidationRule
{
    /** @param  bool  $times  also refuse times ("às 22h"), which show someone's routine */
    public function __construct(private bool $times = false) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $reason = PersonalData::check(is_string($value) ? $value : null, $this->times);
        if ($reason !== null) {
            $fail("Este texto $reason. Não escreva dados pessoais: descreva o lugar, não as pessoas.");
        }
    }
}
