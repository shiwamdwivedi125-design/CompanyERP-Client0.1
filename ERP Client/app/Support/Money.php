<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Exact decimal-safe monetary arithmetic helper (bcmath-backed).
 * All critical financial calculations must run through this helper on the backend.
 */
final class Money
{
    public const SCALE = 2;

    public static function add(string|int|float|null $a, string|int|float|null $b, int $scale = self::SCALE): string
    {
        return bcadd(self::norm($a, $scale + 2), self::norm($b, $scale + 2), $scale);
    }

    public static function sub(string|int|float|null $a, string|int|float|null $b, int $scale = self::SCALE): string
    {
        return bcsub(self::norm($a, $scale + 2), self::norm($b, $scale + 2), $scale);
    }

    public static function mul(string|int|float|null $a, string|int|float|null $b, int $scale = self::SCALE): string
    {
        return self::round(bcmul(self::norm($a, 6), self::norm($b, 6), 8), $scale);
    }

    public static function div(string|int|float|null $a, string|int|float|null $b, int $scale = self::SCALE): string
    {
        $divisor = self::norm($b, 6);
        if (bccomp($divisor, '0', 6) === 0) {
            return self::norm('0', $scale);
        }
        return self::round(bcdiv(self::norm($a, 6), $divisor, 8), $scale);
    }

    public static function percent(string|int|float|null $amount, string|int|float|null $rate, int $scale = self::SCALE): string
    {
        $product = bcmul(self::norm($amount, 6), self::norm($rate, 6), 8);
        return self::round(bcdiv($product, '100', 8), $scale);
    }

    public static function cmp(string|int|float|null $a, string|int|float|null $b, int $scale = self::SCALE): int
    {
        return bccomp(self::norm($a, $scale), self::norm($b, $scale), $scale);
    }

    public static function eq(string|int|float|null $a, string|int|float|null $b, int $scale = self::SCALE): bool
    {
        return self::cmp($a, $b, $scale) === 0;
    }

    public static function isPositive(string|int|float|null $a, int $scale = self::SCALE): bool
    {
        return self::cmp($a, '0', $scale) > 0;
    }

    public static function isNegative(string|int|float|null $a, int $scale = self::SCALE): bool
    {
        return self::cmp($a, '0', $scale) < 0;
    }

    public static function maxZero(string|int|float|null $a, int $scale = self::SCALE): string
    {
        return self::cmp($a, '0', $scale) < 0 ? self::norm('0', $scale) : self::norm($a, $scale);
    }

    public static function round(string $number, int $scale = self::SCALE): string
    {
        $negative = str_starts_with(trim($number), '-');
        $abs = ltrim(trim($number), '+-');
        $factor = bcpow('10', (string) $scale, 0);
        $shifted = bcmul($abs, $factor, 8);
        $half = bcadd($shifted, '0.5', 8);
        $dot = strpos($half, '.');
        $intPart = $dot === false ? $half : substr($half, 0, $dot);
        $result = bcdiv($intPart, $factor, $scale);
        if ($negative && bccomp($result, '0', $scale) !== 0) {
            return '-' . $result;
        }
        return $result;
    }

    public static function norm(string|int|float|null $value, int $scale = self::SCALE): string
    {
        if ($value === null || $value === '') {
            return number_format(0, $scale, '.', '');
        }
        if (is_int($value)) {
            return bcadd((string) $value, '0', $scale);
        }
        if (is_float($value)) {
            if (!is_finite($value)) {
                return number_format(0, $scale, '.', '');
            }
            return self::round(number_format($value, 8, '.', ''), $scale);
        }
        $clean = str_replace([',', ' ', '₹', '$', '€', '£'], '', trim($value));
        if (!is_numeric($clean)) {
            return number_format(0, $scale, '.', '');
        }
        return self::round($clean, $scale);
    }

    public static function format(string|int|float|null $value, string $symbol = '₹'): string
    {
        $float = (float) self::norm($value, 2);
        $neg = $float < 0;
        $abs = abs($float);
        $formatted = $symbol . number_format($abs, 2);
        return $neg ? '-' . $formatted : $formatted;
    }
}
