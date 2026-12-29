<?php

namespace App\Support;

/**
 * Decimal-safe monetary arithmetic using BCMath (scale 2 / 4).
 * Never use PHP float for financial calculations (NFR-005).
 */
final class Money
{
    public const SCALE = 2;

    public static function normalize(int|string|null $value): string
    {
        if ($value === null || $value === '') {
            return '0.00';
        }

        $clean = trim((string) $value);

        return bcadd($clean, '0', self::SCALE);
    }

    public static function add(int|string|null $a, int|string|null $b): string
    {
        return bcadd(self::normalize($a), self::normalize($b), self::SCALE);
    }

    public static function sub(int|string|null $a, int|string|null $b): string
    {
        return bcsub(self::normalize($a), self::normalize($b), self::SCALE);
    }

    public static function mul(int|string|null $a, int|string|null $b): string
    {
        return bcmul(self::normalize($a), self::normalize($b), self::SCALE);
    }

    public static function div(int|string|null $a, int|string|null $b, int $scale = self::SCALE): ?string
    {
        $divisor = self::normalize($b);
        if (bccomp($divisor, '0', self::SCALE) === 0) {
            return null;
        }

        return bcdiv(self::normalize($a), $divisor, $scale);
    }

    /**
     * Calculate percentage (numerator / denominator * 100) rounded to 2 decimal places.
     * Returns 0.0 if denominator is zero or null.
     */
    public static function percentage(int|string|null $numerator, int|string|null $denominator): float
    {
        $den = self::normalize($denominator);
        if (bccomp($den, '0', self::SCALE) === 0) {
            return 0.0;
        }

        $num = self::normalize($numerator);
        $ratio = bcdiv(bcmul($num, '100', 6), $den, 4);

        return (float) bcadd($ratio, bccomp($ratio, '0', 4) >= 0 ? '0.005' : '-0.005', 2);
    }

    public static function compare(int|string|null $a, int|string|null $b): int
    {
        return bccomp(self::normalize($a), self::normalize($b), self::SCALE);
    }

    public static function isZero(int|string|null $value): bool
    {
        return bccomp(self::normalize($value), '0', self::SCALE) === 0;
    }

    public static function formatIdr(int|string|null $value): string
    {
        if ($value === null || $value === '') {
            return 'Rp 0,00';
        }

        $normalized = self::normalize($value);
        $negative = str_starts_with($normalized, '-');
        $abs = $negative ? substr($normalized, 1) : $normalized;
        [$intPart, $decPart] = explode('.', $abs);

        $formattedInt = strrev(implode('.', str_split(strrev($intPart), 3)));

        return ($negative ? '-Rp ' : 'Rp ').$formattedInt.','.$decPart;
    }
}
