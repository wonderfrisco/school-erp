<?php

namespace App\Rules;

use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * One phone number per field: a Ghana number (typing slips such as spaces,
 * a letter O or a missing leading 0 are fine) or one number abroad (+44…).
 * Save the value with PhoneNumber::forStorage() so it is kept tidy.
 */
class OnePhoneNumber implements ValidationRule
{
    public function __construct(private string $other = 'Put any other number in its own field.') {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && trim($value) !== '' && ($error = PhoneNumber::entryError($value, $this->other))) {
            $fail($error);
        }
    }
}
