<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Task\Power;

use Contao\StringUtil;

/**
 * HTML of the "cloze" and "sort" tasks for the solution, the evaluation sheet and the worksheet.
 */
final class PowerHtml
{
    /**
     * Rows of a cloze task, every box rendered by $box(part, index).
     */
    public static function rows(array $items, \Closure $box): string
    {
        $out = '';

        foreach ($items as $row) {
            $out .= '<div class="st-clrow">'.self::parts($row, $box).'</div>';
        }

        return $out;
    }

    public static function parts(array $row, \Closure $box): string
    {
        $html = '';

        foreach ($row as $p) {
            if (isset($p['t'])) {
                $html .= $p['t'];
            } elseif (isset($p['frac'])) {
                $html .= '<span class="fr"><span class="nu">'.self::parts($p['frac'][0], $box).'</span><span class="de">'.self::parts($p['frac'][1], $box).'</span></span>';
            } else {
                $b = $box($p, (int) ($p['in'] ?? $p['cmp']));
                $html .= empty($p['sup']) ? $b : '<sup>'.$b.'</sup>';
            }
        }

        return $html;
    }

    /**
     * Cloze: the rows with the solutions in bold. Sort: the cards in the right order.
     */
    public static function solution(array $a): string
    {
        if ('sort' === $a['type']) {
            return implode(self::sign($a), array_map(static fn (int $k): string => '<span class="st-pcard">'.$a['cards'][$k].'</span>', self::sorted($a)));
        }

        return self::rows($a['items'], static fn (array $p, int $i): string => '<b>'.($a['show'][$i] ?? '').'</b>');
    }

    /**
     * Worksheet: empty boxes; cards with letters and a row of boxes for the letters.
     */
    public static function blank(array $a): string
    {
        if ('sort' === $a['type']) {
            $cards = '';

            foreach ($a['cards'] as $k => $card) {
                $cards .= '<span class="st-pcard"><b>'.\chr(65 + $k).'</b>&nbsp; '.$card.'</span>';
            }

            return '<div class="st-pcards">'.$cards.'</div><div class="st-clrow">'.implode(self::sign($a), array_fill(0, \count($a['cards']), '<span class="box sm"></span>')).'</div>';
        }

        return self::rows($a['items'], static fn (array $p): string => '<span class="box '.(isset($p['cmp']) || 's' === ($p['w'] ?? '') ? 'sm' : ('l' === ($p['w'] ?? '') ? 'wide' : '')).'"></span>');
    }

    /**
     * Worksheet solution: sorted letters and cards.
     */
    public static function blankSolution(array $a): string
    {
        if ('sort' !== $a['type']) {
            return self::solution($a);
        }

        return '<div class="st-clrow"><b>'.implode(self::sign($a), array_map(static fn (int $k): string => \chr(65 + $k), self::sorted($a))).'</b></div>'.self::solution($a);
    }

    /**
     * Evaluation sheet: the student's answers, green when right; wrong ones struck through with
     * the solution. Sort: the student's order with a green or red sign between the cards.
     */
    public static function evaluation(array $a, mixed $given, array $correct): string
    {
        if ('sort' === $a['type']) {
            if (!\is_array($given) || \count($given) !== \count($a['cards'])) {
                return '<div class="st-clrow">– (nicht sortiert)</div><div class="st-clrow">Richtig: '.self::solution($a).'</div>';
            }

            $html = '';

            foreach (array_values($given) as $n => $k) {
                if ($n > 0) {
                    $html .= '<span class="'.(empty($correct[$n - 1]) ? 'bad' : 'okv').'">'.self::sign($a).'</span>';
                }

                $html .= '<span class="st-pcard">'.($a['cards'][(int) $k] ?? '?').'</span>';
            }

            return '<div class="st-clrow">'.$html.'</div><div class="st-clrow">Richtig: '.self::solution($a).'</div>';
        }

        $given = \is_array($given) ? $given : [];

        return self::rows($a['items'], static function (array $p, int $i) use ($a, $given, $correct): string {
            $raw = trim((string) ($given[$i] ?? ''));
            $shown = '' === $raw ? '–' : StringUtil::specialchars($raw);

            return !empty($correct[$i]) ? '<span class="okv">'.$shown.'</span>' : '<s>'.$shown.'</s>&nbsp;<b>'.($a['show'][$i] ?? '').'</b>';
        });
    }

    /**
     * Card indices in the right order (stable for equal numbers).
     *
     * @return list<int>
     */
    public static function sorted(array $a): array
    {
        $order = array_keys($a['v']);
        $desc = 'desc' === ($a['dir'] ?? 'asc');
        usort($order, static function (int $x, int $y) use ($a, $desc): int {
            $c = (Dec::parse((string) $a['v'][$x]) ?? new Dec(0))->cmp(Dec::parse((string) $a['v'][$y]) ?? new Dec(0));

            return ($desc ? -$c : $c) ?: $x <=> $y;
        });

        return $order;
    }

    private static function sign(array $a): string
    {
        return 'desc' === ($a['dir'] ?? 'asc') ? ' &gt; ' : ' &lt; ';
    }
}
