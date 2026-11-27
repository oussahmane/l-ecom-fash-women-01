<?php

namespace App\Rules;

use App\Support\AlgerianMobile;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

final class AlgerianMobileRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || AlgerianMobile::normalize($value) === null) {
            $fail(__('orders.validation.phone'));
        }
    }
}
