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
 * Custom number formats as they are typed in Excel under «Zellen formatieren»: 0.000 "kg",
 * "CHF" #'##0.00, 0 "cm³".
 *
 * Understood: 0 and # for digits, one decimal point, a thousands separator between the digits
 * (' as in Switzerland, also ’ and ,), text in quotation marks, \ before a single character,
 * spaces and hyphens. Sections (;), colours, dates and percent are not part of it.
 *
 * A format is right if it shows numbers the way the solution does: the number of the task and
 * three more, so that a typed-in text, a missing leading zero and too few decimals are noticed.
 * cm2 counts as cm². A thousands separator may be added where the task does not ask for one.
 */
final class NumberFormat
{
    private const OTHERS = [0.5, 1234.5, 2.34567];

    /**
     * @return array{ok: bool, note: string|null, value: string|null}
     */
    public function check(array $v, string $input): array
    {
        try {
            $format = self::parse($input);
        } catch (FormulaError $e) {
            return ['ok' => false, 'note' => $e->note(), 'value' => null];
        }

        $solution = self::parse((string) $v['format']);
        $group = !empty($v['group']);
        $first = self::render($format, (float) $v['value']);

        foreach ([(float) $v['value'], ...self::OTHERS] as $i => $number) {
            $got = self::render($format, $number);

            if (self::plain($got, $group) !== self::plain(self::render($solution, $number), $group)) {
                $shown = str_replace('|', '¦', $got);

                return ['ok' => false, 'note' => 0 === $i ? 'fmtvalue|'.$shown : 'fmtother|'.self::digits($number, 0, 5, false, 1).'|'.$shown, 'value' => $first];
            }
        }

        return ['ok' => true, 'note' => null, 'value' => $first];
    }

    /**
     * The number as a cell with this format shows it.
     */
    public static function apply(string $code, float|int $number): string
    {
        return self::render(self::parse($code), (float) $number);
    }

    /**
     * @return array{prefix: string, suffix: string, int: int, min: int, max: int, group: bool}
     */
    public static function parse(string $code): array
    {
        $chars = mb_str_split(trim($code));
        $n = \count($chars);

        if (0 === $n) {
            throw new FormulaError('fmtnone');
        }

        if ('=' === $chars[0]) {
            throw new FormulaError('fmtformula');
        }

        if ($n > 60) {
            throw new FormulaError('fmtsyntax');
        }

        $f = ['prefix' => '', 'suffix' => '', 'int' => 0, 'min' => 0, 'max' => 0, 'group' => false];
        // 0: before the number, 1: digits before the point, 2: decimals, 3: after the number
        $state = 0;
        $digits = 0;

        for ($i = 0; $i < $n; ++$i) {
            $ch = $chars[$i];

            if ('0' === $ch || '#' === $ch) {
                if (3 === $state) {
                    throw new FormulaError('fmtsyntax');
                }

                $state = max(1, $state);
                ++$digits;

                if (1 === $state) {
                    $f['int'] = '0' === $ch ? $f['int'] + 1 : $f['int'];
                } else {
                    ++$f['max'];
                    $f['min'] = '0' === $ch ? $f['max'] : $f['min'];
                }

                continue;
            }

            if ('.' === $ch) {
                if ($state >= 2) {
                    throw new FormulaError('fmtsyntax');
                }

                $state = 2;

                continue;
            }

            // Thousands separator: only between two digits before the point
            if (\in_array($ch, ["'", '’', ','], true)) {
                if (1 !== $state || !\in_array($chars[$i + 1] ?? '', ['0', '#'], true)) {
                    throw new FormulaError('fmtsep', [$ch]);
                }

                $f['group'] = true;

                continue;
            }

            if ('"' === $ch) {
                $end = array_search('"', \array_slice($chars, $i + 1), true);

                if (false === $end) {
                    throw new FormulaError('quote');
                }

                $text = implode('', \array_slice($chars, $i + 1, $end));
                $i += $end + 1;
            } elseif ('\\' === $ch && $i + 1 < $n) {
                $text = $chars[++$i];
            } elseif (' ' === $ch || '-' === $ch) {
                $text = $ch;
            } elseif (preg_match('/\p{L}/u', $ch)) {
                // Letters without quotation marks: the whole word for the hint (cm2, CHF)
                $word = '';

                for (; $i < $n && preg_match('/[\p{L}\d²³]/u', $chars[$i]); ++$i) {
                    $word .= $chars[$i];
                }

                throw new FormulaError('fmtquote', [$word]);
            } else {
                throw new FormulaError('fmtchar', [$ch]);
            }

            if (0 === $state) {
                $f['prefix'] .= $text;
            } else {
                $state = 3;
                $f['suffix'] .= $text;
            }
        }

        if (0 === $digits) {
            throw new FormulaError('fmtnone');
        }

        return $f;
    }

    private static function render(array $f, float $number): string
    {
        return ($number < 0 ? '-' : '').$f['prefix'].self::digits(abs($number), $f['min'], $f['max'], $f['group'], $f['int']).$f['suffix'];
    }

    /**
     * Rounded as Excel does it (half away from zero), optional decimals without trailing zeros.
     */
    private static function digits(float $number, int $min, int $max, bool $group, int $int): string
    {
        $max = min($max, 10);
        $rounded = floor(abs($number) * 10 ** $max + 0.5 + 1e-9) / 10 ** $max;
        [$whole, $decimals] = explode('.', number_format($rounded, $max, '.', '')) + [1 => ''];
        $decimals = substr($decimals, 0, $min).rtrim(substr($decimals, $min), '0');
        $whole = '0' === $whole && 0 === $int ? '' : str_pad($whole, $int, '0', STR_PAD_LEFT);

        if ($group) {
            $whole = str_replace(' ', '’', strrev(implode(' ', str_split(strrev($whole), 3))));
        }

        return $whole.('' !== $decimals ? '.'.$decimals : '');
    }

    /**
     * For comparing: cm2 = cm², no thousands separator unless the task asks for it.
     */
    private static function plain(string $shown, bool $group): string
    {
        $shown = strtr($shown, ['²' => '2', '³' => '3']);

        return $group ? $shown : str_replace('’', '', $shown);
    }
}
