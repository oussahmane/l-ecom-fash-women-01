<?php

namespace App\Support;

final class AlgerianMobile
{
    public static function normalize(string $input): ?string
    {
        $digits = preg_replace('/\D+/', '', $input) ?? '';

        if (str_starts_with($digits, '00213')) {
            $digits = substr($digits, 2);
        }

        if (str_starts_with($digits, '213') && strlen($digits) === 12) {
            $national = substr($digits, 3);
        } elseif (str_starts_with($digits, '0') && strlen($digits) === 10) {
            $national = substr($digits, 1);
        } else {
            return null;
        }

        if (preg_match('/^[567]\d{8}$/', $national) !== 1) {
            return null;
        }

        return '+213'.$national;
    }
}
