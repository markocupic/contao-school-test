<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Task\Power;

/**
 * HTML of powers of ten and of the cloze parts.
 */
final class Pow
{
    /**
     * Exponent with minus sign "−".
     */
    public static function e(int $e): string
    {
        return $e < 0 ? '−'.abs($e) : (string) $e;
    }

    /**
     * 10<sup>−3</sup>
     */
    public static function p(int $e): string
    {
        return '10<sup>'.self::e($e).'</sup>';
    }

    /**
     * 2.5 · 10<sup>6</sup> (mantissa as decimal string, also not normalized like "235")
     */
    public static function sci(string $m, int $e): string
    {
        return (Dec::parse($m) ?? new Dec(0))->display().'&#8239;·&#8239;'.self::p($e);
    }

    public static function t(string $html): array
    {
        return ['t' => $html];
    }

    /**
     * Input box: $sup = in the exponent, $size s (exponent), m (number) or l (long number).
     */
    public static function in(int $index, bool $sup = false, string $size = 'm'): array
    {
        return ['in' => $index, 'sup' => $sup, 'w' => $sup ? 's' : $size];
    }

    /**
     * Box with «<», «>», «=».
     */
    public static function cmp(int $index): array
    {
        return ['cmp' => $index];
    }

    /**
     * Fraction: numerator and denominator are lists of parts.
     */
    public static function frac(array $top, array $bottom): array
    {
        return ['frac' => [$top, $bottom]];
    }
}
