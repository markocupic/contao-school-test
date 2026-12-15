<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Task\Excel;

use Contao\StringUtil;

/**
 * Tasks of the answer type "formula" on paper: worksheet, solution sheet and evaluation sheet.
 */
final class ExcelHtml
{
    /**
     * The table with column letters and row numbers. Cells that are asked for are yellow and show
     * the letter of their field, with $solved their value.
     */
    public static function table(array $a, bool $solved = false): string
    {
        $rows = $a['sheet'];
        $width = max(array_map('count', $rows));
        $html = '<tr><th></th>';

        for ($c = 1; $c <= $width; ++$c) {
            $html .= '<th>'.FormulaParser::colName($c).'</th>';
        }

        $html .= '</tr>';

        foreach ($rows as $ri => $row) {
            $html .= '<tr><th>'.($ri + 1).'</th>';

            foreach ($row as $cell) {
                $class = [];
                $text = StringUtil::specialchars((string) ($cell['t'] ?? ''));
                $field = $cell['k'] ?? $cell['f'] ?? null;

                if (null !== $field) {
                    $class[] = isset($cell['k']) ? 'xk' : 'xf';
                    // A number to format keeps its number next to the letter
                    $text = $solved ? StringUtil::specialchars((string) ($cell['s'] ?? '')) : (isset($cell['k']) ? \chr(97 + $field).')'.('' !== $text ? ' '.$text : '') : '');
                }

                if (isset($cell['n']) || (null !== $field && $solved)) {
                    $class[] = 'xn';
                }

                if (isset($cell['h'])) {
                    $class[] = 'xh';
                }

                $html .= '<td'.($class ? ' class="'.implode(' ', $class).'"' : '').'>'.$text.'</td>';
            }

            $html .= '</tr>';
        }

        return ($a['svg'] ?? '' ? '<div class="fig xfig">'.$a['svg'].'</div>' : '').'<table class="xl">'.$html.'</table>';
    }

    /**
     * Worksheet: the table and a line to write on for every field.
     */
    public static function blank(array $a): string
    {
        $out = '';

        foreach ($a['fields'] as $i => $f) {
            $label = '<b>'.\chr(97 + $i).')</b> '.StringUtil::specialchars((string) $f['prompt']);

            if ('choice' === $f['kind']) {
                $out .= '<div class="trow">'.$label.'<div class="choice">'.implode(' ', array_map(static fn (string $o): string => '<span class="tick"></span> '.StringUtil::specialchars($o), $f['options'])).'</div></div>';
            } else {
                $out .= '<div class="trow">'.$label.' <span class="tag">'.self::cells($f).'</span> <span class="box xwide"></span></div>';
            }
        }

        return self::table($a).$out;
    }

    /**
     * Solution sheet: the table with all values and the formula of every field.
     */
    public static function solution(array $a): string
    {
        $out = '';

        foreach ($a['fields'] as $i => $f) {
            $out .= '<div><b>'.\chr(97 + $i).')</b> '.('choice' !== $f['kind'] ? self::cells($f).': ' : '').$a['v'][$i]['show'].'</div>';
        }

        return self::table($a, true).$out;
    }

    /**
     * Evaluation sheet: every field with the student's answer, the solution next to wrong ones.
     */
    public static function evaluation(array $a, array $given, array $correct): string
    {
        $out = '';

        foreach ($a['fields'] as $i => $f) {
            $v = $a['v'][$i];
            $raw = trim((string) ($given[$i] ?? ''));

            if ('choice' === $f['kind']) {
                $shown = '' === $raw ? '–' : StringUtil::specialchars((string) ($f['options'][(int) $raw] ?? '–'));
            } else {
                $shown = '' === $raw ? '–' : '<code>'.StringUtil::specialchars($raw).'</code>';
            }

            $answer = !empty($correct[$i]) ? '<span class="okv">'.$shown.'</span>' : '<s>'.$shown.'</s> <b>'.$v['show'].'</b>';
            $out .= '<div><b>'.\chr(97 + $i).')</b> '.StringUtil::specialchars((string) $f['prompt']).' '.('choice' !== $f['kind'] ? '<span class="tag">'.self::cells($f).'</span> ' : '').$answer.'</div>';
        }

        return self::table($a).'<div class="angans">'.$out.'</div>';
    }

    /**
     * "F2" or "F2 bis F7".
     */
    public static function cells(array $f): string
    {
        return $f['cell'].(isset($f['fill']) ? ' bis '.$f['fill'] : '');
    }
}
