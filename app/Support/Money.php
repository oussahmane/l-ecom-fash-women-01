<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\Exception\MathException;

final class Money
{
    public static function format(string $amount): string
    {
        $scaled = BigDecimal::of($amount)->toScale(2);
        $negative = $scaled->isNegative();
        $plain = (string) $scaled->abs();
        [$whole, $fraction] = array_pad(explode('.', $plain, 2), 2, '00');
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', "\u{00A0}", $whole) ?? $whole;
        $formatted = $fraction === '00' ? $whole : $whole.','.$fraction;

        return ($negative ? '-' : '').$formatted.' DZD';
    }

    public static function isPositive(string $amount): bool
    {
        try {
            return BigDecimal::of($amount)->isGreaterThanOrEqualTo('0.01');
        } catch (MathException) {
            return false;
        }
    }

    public static function same(string $left, string $right): bool
    {
        return BigDecimal::of($left)->isEqualTo(BigDecimal::of($right));
    }
}
