<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Task\Excel;

/**
 * How the numbers of a table are shown (the students see the formatted value, as in Excel).
 */
final class ExcelFormat
{
    /**
     * @param string $code int, d1, d2, d3, d5, chf, pct0, pct1, pct2, time or a unit after "u:" with the
     *                     decimals, e.g. "u:cm:2"; anything else: up to four decimals
     */
    public static function format(float|int|string|null $v, string $code): string
    {
        if (null === $v) {
            return '';
        }

        if (!\is_int($v) && !\is_float($v)) {
            return (string) $v;
        }

        if (str_starts_with($code, 'u:')) {
            [, $unit, $digits] = explode(':', $code) + [2 => '0'];

            return self::number($v, (int) $digits).' '.$unit;
        }

        return match ($code) {
            'int' => self::number($v, 0),
            'd1' => self::number($v, 1),
            'd2' => self::number($v, 2),
            'd3' => self::number($v, 3),
            'd5' => self::number($v, 5),
            'chf' => 'CHF '.self::number($v, 2),
            'pct0' => self::number($v * 100, 0).' %',
            'pct1' => self::number($v * 100, 1).' %',
            'pct2' => self::number($v * 100, 2).' %',
            'time' => self::time($v),
            default => rtrim(rtrim(number_format(round($v, 4), 4, '.', ''), '0'), '.'),
        };
    }

    /**
     * Format of a cell: its own ("B3"), else the one of its column ("B").
     */
    public static function of(array $fmt, string $cell): string
    {
        return (string) ($fmt[$cell] ?? $fmt[preg_replace('/\d+$/', '', $cell)] ?? '');
    }

    private static function number(float|int $v, int $digits): string
    {
        return number_format(FormulaEvaluator::round((float) $v, $digits), $digits, '.', '’');
    }

    private static function time(float|int $v): string
    {
        $s = (int) round($v * 86400);
        $a = abs($s);

        return ($s < 0 ? '-' : '').intdiv($a, 3600).':'.str_pad((string) intdiv($a % 3600, 60), 2, '0', STR_PAD_LEFT).':'.str_pad((string) ($a % 60), 2, '0', STR_PAD_LEFT);
    }
}
