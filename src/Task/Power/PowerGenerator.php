<?php

declare(strict_types=1);

/*HEADER*/

namespace Markocupic\ContaoSchoolTest\Task\Power;

use Markocupic\ContaoSchoolTest\Task\Util;

/**
 * Powers of ten and scientific notation («Zehnhoch», Mathbuch 3, LU 16).
 *
 * Answer types: "cloze" (rows with boxes, also in the exponent, and «<, >, =» choices; one point
 * per box) and "sort" (cards to put in order; one point per neighbouring pair in the right order).
 *
 * Difficulty: easy = Niveau C (small exponents, at most one decimal in front of the power),
 * medium and hard = Niveau B/A (bigger exponents, more decimals, not normalized notations).
 * Exponents: "pos" = only positive exponents (numbers ≥ 1), "all" = positive and negative.
 */
final class PowerGenerator
{
    public const KINDS = ['potenz', 'zerlegen', 'wiss', 'rechnen', 'kopf', 'vergleich', 'ordnen'];

    public const LEVELS = ['easy', 'medium', 'hard'];

    public const EXPONENTS = ['pos', 'all'];

    /**
     * Number words of powers of ten (German, translated in TaskPresenter).
     */
    public const WORDS = [
        6 => '1 Million',
        7 => '10 Millionen',
        8 => '100 Millionen',
        9 => '1 Milliarde',
        10 => '10 Milliarden',
        11 => '100 Milliarden',
        12 => '1 Billion',
    ];

    private const MAX_POS = ['easy' => 6, 'medium' => 9, 'hard' => 12];

    private const MAX_NEG = ['easy' => 4, 'medium' => 6, 'hard' => 9];

    private string $level = 'medium';

    private bool $neg = true;

    /**
     * Rows of the cloze task being built.
     */
    private array $items = [];

    private array $v = [];

    private array $show = [];

    private array $way = [];

    public function build(string $kind, string $level = 'medium', string $exponents = 'all'): array
    {
        $this->level = \in_array($level, self::LEVELS, true) ? $level : 'medium';
        $this->neg = 'pos' !== $exponents;
        $this->items = [];
        $this->v = [];
        $this->show = [];
        $this->way = [];

        return match ($kind) {
            'potenz' => $this->potenz(),
            'zerlegen' => $this->zerlegen(),
            'wiss' => $this->wiss(),
            'rechnen' => $this->rechnen(),
            'kopf' => $this->kopf(),
            'vergleich' => $this->vergleich(),
            default => $this->ordnen(),
        };
    }

    /* ---------- Zahl ↔ Zehnerpotenz ---------- */

    private function potenz(): array
    {
        $exps = $this->distinctExps(3, true);
        $dirs = Util::shuffle(['to', 'from', Util::pick(['to', 'from'])]);

        foreach ($exps as $k => $e) {
            $n = Dec::pow10($e);

            if ('to' === $dirs[$k]) {
                $lhs = $this->numberHtml($e, true);
                $i = $this->box((string) $e, Pow::e($e));
                $this->items[] = [Pow::t($lhs.' = 10'), Pow::in($i, true)];
                $this->way[] = $lhs.' = '.Pow::p($e);

                continue;
            }

            // Negative exponent: as decimal or as fraction 1/…
            if ($e < 0 && Util::chance(0.4)) {
                $den = Dec::pow10(-$e);
                $i = $this->box($den->str(), $den->display());
                $this->items[] = [Pow::t(Pow::p($e).' = '), Pow::frac([Pow::t('1')], [Pow::in($i, false, 'l')])];
                $this->way[] = Pow::p($e).' = '.Util::f('1', $den->display()).' = '.$n->display();

                continue;
            }

            $i = $this->box($n->str(), $n->display());
            $this->items[] = [Pow::t(Pow::p($e).' = '), Pow::in($i, false, 'l')];
            $this->way[] = Pow::p($e).' = '.$n->display();
        }

        return $this->cloze('Ergänze.');
    }

    /* ---------- Zerlegen in Zehnerpotenzen (Stellentafel) ---------- */

    private function zerlegen(): array
    {
        // Compose: 3·10^4 + 5·10^2 + 7·10^0 = ?
        $terms = $this->terms();
        $shown = 'hard' === $this->level ? Util::shuffle($terms) : $terms;
        $sum = new Dec(0);

        foreach ($terms as [$d, $e]) {
            $sum = $sum->add(new Dec($d, $e));
        }

        $lhs = implode(' + ', array_map(static fn (array $t): string => $t[0].'&#8239;·&#8239;'.Pow::p($t[1]), $shown));
        $i = $this->box($sum->str(), $sum->display());
        $this->items[] = [Pow::t($lhs.' = '), Pow::in($i, false, 'l')];
        $this->way[] = $lhs.' = '.$sum->display();

        // Decompose: 40'305 = 4·10^☐ + 3·10^☐ + 5·10^☐
        $terms = $this->terms();
        $sum = new Dec(0);

        foreach ($terms as [$d, $e]) {
            $sum = $sum->add(new Dec($d, $e));
        }

        $row = [Pow::t($sum->display().' = ')];
        $way = [];

        foreach ($terms as $k => [$d, $e]) {
            $row[] = Pow::t(($k > 0 ? ' + ' : '').$d.'&#8239;·&#8239;10');
            $row[] = Pow::in($this->box((string) $e, Pow::e($e)), true);
            $way[] = $d.'&#8239;·&#8239;'.Pow::p($e);
        }

        $this->items[] = $row;
        $this->way[] = $sum->display().' = '.implode(' + ', $way);

        return $this->cloze('Ergänze.');
    }

    /**
     * 3 or 4 terms digit · 10^e with different exponents, biggest first.
     *
     * @return list<array{0: int, 1: int}>
     */
    private function terms(): array
    {
        $count = 'easy' === $this->level ? 3 : Util::pick([3, 4]);
        $top = ['easy' => 4, 'medium' => 6, 'hard' => 7][$this->level];
        $low = $this->neg ? -['easy' => 2, 'medium' => 3, 'hard' => 4][$this->level] : 0;

        do {
            $exps = \array_slice(Util::shuffle(range($low, $top)), 0, $count);
            rsort($exps);
        } while ($this->neg && min($exps) >= 0 && Util::chance(0.75));

        return array_map(static fn (int $e): array => [Util::ri(1, 9), $e], $exps);
    }

    /* ---------- Wissenschaftliche Schreibweise ---------- */

    private function wiss(): array
    {
        $forms = match ($this->level) {
            'easy' => Util::shuffle(['to', 'to', 'from']),
            'medium' => Util::shuffle(['to', 'from', Util::pick(['to', 'norm'])]),
            default => Util::shuffle(['to', 'from', 'norm']),
        };
        $exps = $this->distinctExps(3, false);

        foreach ($forms as $k => $form) {
            $m = $this->mant();
            $e = $exps[$k];
            $n = Dec::sci($m, $e);
            [$nm, $ne] = $n->sciParts();

            if ('from' === $form) {
                $i = $this->box($n->str(), $n->display());
                $this->items[] = [Pow::t(Pow::sci($m, $e).' = '), Pow::in($i, false, 'l')];
                $this->way[] = Pow::sci($m, $e).' = '.$n->display();

                continue;
            }

            // Not normalized: 235 · 10^−4 or 0.0235 · 10^8
            if ('norm' === $form) {
                $s = Util::pick(array_values(array_filter([-3, -2, -1, 1, 2, 3], fn (int $s): bool => $this->neg || $e - $s >= 0)));
                $k2 = Dec::sci($m, $s);
                $lhs = Pow::sci($k2->str(), $e - $s);
            } else {
                $lhs = $n->display();
            }

            $i = $this->box((Dec::parse($nm) ?? new Dec(0))->str(), (Dec::parse($nm) ?? new Dec(0))->display());
            $j = $this->box((string) $ne, Pow::e($ne));
            $this->items[] = [Pow::t($lhs.' = '), Pow::in($i), Pow::t('&#8239;·&#8239;10'), Pow::in($j, true)];
            $this->way[] = $lhs.' = '.Pow::sci($nm, $ne);
        }

        return $this->cloze('Ergänze.');
    }

    /* ---------- Rechnen mit Zehnerpotenzen ---------- */

    private function rechnen(): array
    {
        $ops = match ($this->level) {
            'easy' => Util::shuffle(['prod', 'quot', Util::pick(['prod', 'quot'])]),
            'medium' => Util::shuffle(['prod', 'quot', Util::pick(['pow', 'digits'])]),
            default => Util::shuffle([Util::pick(['missProd', 'missQuot']), 'pow', Util::pick(['quot', 'prod', 'missQuot'])]),
        };
        $max = ['easy' => 6, 'medium' => 8, 'hard' => 10][$this->level];

        foreach ($ops as $op) {
            for ($try = 0; $try < 50; ++$try) {
                $a = $this->rexp($max);
                $b = $this->rexp($max);

                [$lhs, $answer, $rhs, $result] = match ($op) {
                    'prod' => [Pow::p($a).' · '.Pow::p($b).' = 10', $a + $b, '', $a + $b],
                    'quot' => [Pow::p($a).' : '.Pow::p($b).' = 10', $a - $b, '', $a - $b],
                    'pow' => ['('.Pow::p($a = $this->rexp(5) ?: 2).')<sup>'.($b = Util::ri(2, 4)).'</sup> = 10', $a * $b, '', $a * $b],
                    'digits' => [Dec::pow10($a)->display().' · '.Dec::pow10($b)->display().' = 10', $a + $b, '', $a + $b],
                    'missProd' => [Pow::p($a).' · 10', $b, ' = '.Pow::p($a + $b), $a + $b],
                    default => [Pow::p($a).' : 10', $b, ' = '.Pow::p($a - $b), $a - $b],
                };

                // Only positive exponents: nothing below zero, not even the unknown
                if ((!$this->neg && ($a < 0 || $b < 0 || $result < 0 || $answer < 0)) || abs($result) > 18 || 0 === $a) {
                    continue;
                }

                break;
            }

            $i = $this->box((string) $answer, Pow::e($answer));
            $row = [Pow::t($lhs), Pow::in($i, true)];

            if ('' !== $rhs) {
                $row[] = Pow::t($rhs);
            }

            $this->items[] = $row;
            $this->way[] = match ($op) {
                'prod', 'digits' => Pow::p($a).' · '.Pow::p($b).' = 10<sup>'.Pow::e($a).' + '.$this->par($b).'</sup> = '.Pow::p($result),
                'quot' => Pow::p($a).' : '.Pow::p($b).' = 10<sup>'.Pow::e($a).' − '.$this->par($b).'</sup> = '.Pow::p($result),
                'pow' => '('.Pow::p($a).')<sup>'.$b.'</sup> = 10<sup>'.Pow::e($a).' · '.$b.'</sup> = '.Pow::p($result),
                'missProd' => Pow::e($a).' + '.$this->par($b).' = '.Pow::e($result).' → '.Pow::p($a).' · '.Pow::p($b).' = '.Pow::p($result),
                default => Pow::e($a).' − '.$this->par($b).' = '.Pow::e($result).' → '.Pow::p($a).' : '.Pow::p($b).' = '.Pow::p($result),
            };
        }

        return $this->cloze('Schreibe das Ergebnis als Zehnerpotenz.');
    }

    /* ---------- Rechnen in wissenschaftlicher Schreibweise ---------- */

    private function kopf(): array
    {
        $forms = match ($this->level) {
            'easy' => Util::shuffle(['op', Util::pick(['op', 'prod'])]),
            'medium' => Util::shuffle([Util::pick(['op', 'digits']), Util::pick(['prod', 'quot'])]),
            default => Util::shuffle(['digits', Util::pick(['quot', 'prod'])]),
        };

        foreach ($forms as $form) {
            for ($try = 0; $try < 80; ++$try) {
                [$lhs, $result, $way] = $this->kopfTerm($form);

                if (null === $result) {
                    continue;
                }

                [$m, $e] = $result->sciParts();

                if (!$this->neg && $e < 0) {
                    continue;
                }

                break;
            }

            $md = Dec::parse($m) ?? new Dec(0);
            $i = $this->box($md->str(), $md->display());
            $j = $this->box((string) $e, Pow::e($e));
            $this->items[] = [Pow::t($lhs.' = '), Pow::in($i), Pow::t('&#8239;·&#8239;10'), Pow::in($j, true)];
            $this->way[] = $way.' = '.Pow::sci($m, $e);
        }

        return $this->cloze('Rechne im Kopf. Schreibe das Ergebnis in wissenschaftlicher Schreibweise.');
    }

    /**
     * @return array{0: string, 1: Dec|null, 2: string}
     */
    private function kopfTerm(string $form): array
    {
        $small = fn (): string => 'easy' === $this->level ? (string) Util::ri(1, 9) : $this->simple();

        switch ($form) {
            // Half, double, tenth part, five times: 3·10^8 : 2
            case 'op':
                $m = $this->simple();
                $e = $this->rexp(['easy' => 6, 'medium' => 8, 'hard' => 10][$this->level]);
                [$sign, $f] = Util::pick([[':', 2], ['·', 2], [':', 10], ['·', 5], ['·', 10], ['·', 3]]);
                $x = Dec::sci($m, $e);
                $r = ':' === $sign ? $x->div(new Dec($f)) : $x->mul(new Dec($f));
                $lhs = Pow::sci($m, $e).' '.$sign.' '.$f;

                return [$lhs, $r, $lhs.' = '.($r ? $r->display() : '')];

            // (2·10^3) · (4·10^5)
            case 'prod':
                $a = $small();
                $b = (string) Util::ri(2, 9);
                $p = $this->rexp(6);
                $q = $this->rexp(6);
                $r = Dec::sci($a, $p)->mul(Dec::sci($b, $q));
                $lhs = '('.Pow::sci($a, $p).') · ('.Pow::sci($b, $q).')';

                return [$lhs, $r, '('.(Dec::parse($a) ?? new Dec(0))->display().' · '.$b.') · 10<sup>'.Pow::e($p).' + '.$this->par($q).'</sup>'];

            // (6·10^8) : (3·10^−2)
            case 'quot':
                $b = Util::ri(2, 8);
                $a = Dec::parse($small()) ?? new Dec(1);
                $a = $a->mul(new Dec($b));
                $p = $this->rexp(8);
                $q = $this->rexp(6);
                $r = (new Dec($a->c, $a->q + $p))->div(new Dec($b, $q));
                $lhs = '('.Pow::sci($a->str(), $p).') : ('.Pow::sci((string) $b, $q).')';

                return [$lhs, $r, '('.$a->display().' : '.$b.') · 10<sup>'.Pow::e($p).' − '.$this->par($q).'</sup>'];

            // In digits: 8'000 · 200'000 or 0.02 · 7'000'000
            default:
                $x = new Dec(Util::ri(1, 9) * (Util::chance(0.3) ? 10 + Util::ri(1, 9) : 1), $this->rexp(6));
                $y = new Dec(Util::ri(2, 9), $this->rexp(6));
                $div = 'hard' === $this->level && Util::chance(0.5);
                $r = $div ? $x->div($y) : $x->mul($y);
                $lhs = $x->display().($div ? ' : ' : ' · ').$y->display();
                [$xm, $xe] = $x->sciParts();
                [$ym, $ye] = $y->sciParts();

                return [$lhs, $r, Pow::sci($xm, $xe).($div ? ' : ' : ' · ').Pow::sci($ym, $ye)];
        }
    }

    /* ---------- Vergleichen ---------- */

    private function vergleich(): array
    {
        $kinds = Util::shuffle(['eq', 'mant', 'exp', Util::pick('easy' === $this->level ? ['eq', 'mant', 'exp'] : ['eq', 'exp', 'neg'])]);
        $seen = [];

        foreach ($kinds as $kind) {
            for ($try = 0; $try < 50; ++$try) {
                $e = $this->rexp(['easy' => 5, 'medium' => 7, 'hard' => 9][$this->level]);
                $m = $this->simple();
                $x = Dec::sci($m, $e);

                $y = match ($kind) {
                    'eq' => $x,
                    'mant' => Dec::sci($this->simple(), $e),
                    'exp' => Dec::sci($this->simple(), $e + Util::pick([-1, 1])),
                    default => $x->neg(),
                };

                if ('neg' === $kind) {
                    $x = Dec::sci($m, $e + Util::pick([-1, 1]))->neg();
                }

                if ('mant' === $kind && 0 === $x->cmp($y)) {
                    continue;
                }

                if (!$this->neg && ($x->sciParts()[1] < 0 || $y->sciParts()[1] < 0)) {
                    continue;
                }

                $left = $this->rep($x);
                $right = $this->rep($y, $left);

                if ($left === $right || isset($seen[$left.'|'.$right])) {
                    continue;
                }

                break;
            }

            $seen[$left.'|'.$right] = true;
            $c = $x->cmp($y);
            $sign = 0 === $c ? '=' : ($c < 0 ? '<' : '>');
            $i = $this->box($sign, $sign, true);
            $this->items[] = [Pow::t($left.' '), Pow::cmp($i), Pow::t(' '.$right)];
            $l = $left === $x->display() ? $left : $left.' = '.$x->display();
            $r = $right === $y->display() ? $right : $y->display().' = '.$right;
            $this->way[] = $l.' '.htmlspecialchars($sign).' '.$r;
        }

        return $this->cloze('Setze &lt;, &gt; oder = ein.');
    }

    /* ---------- Ordnen ---------- */

    private function ordnen(): array
    {
        $n = ['easy' => 5, 'medium' => 6, 'hard' => 7][$this->level];
        $values = [];
        $cards = [];
        $span = ['easy' => 4, 'medium' => 6, 'hard' => 8][$this->level];
        $base = $this->neg ? Util::ri(-$span, 1) : Util::ri(0, 2);
        $twice = false;
        $isFraction = [];

        // Simple fractions: 3/4 or 1/8 (with negative exponents), 5/2 or 7/4 (only positive ones)
        $simple = $this->neg ? 1 : ('easy' === $this->level ? 1 : 2);
        $pool = Util::shuffle(match (true) {
            $this->neg && 'easy' === $this->level => [[1, 2], [1, 4], [3, 4], [1, 5], [2, 5], [3, 5]],
            $this->neg => [[1, 4], [3, 4], [2, 5], [4, 5], [1, 8], [3, 8], [5, 8], [3, 20], [1, 25], [3, 50]],
            'easy' === $this->level => [[3, 2], [5, 2], [7, 2], [5, 4], [7, 4]],
            default => [[3, 2], [5, 2], [7, 2], [5, 4], [9, 4], [6, 5], [8, 5], [12, 5], [9, 8], [15, 8]],
        });

        foreach (\array_slice($pool, 0, $simple) as [$num, $den]) {
            $values[] = (new Dec($num))->div(new Dec($den)) ?? new Dec(1);
            $cards[] = Util::f((string) $num, (string) $den);
            $isFraction[] = true;
        }

        for ($try = 0; \count($values) < $n && $try < 400; ++$try) {
            $e = $base + Util::ri(0, $span);
            $x = Dec::sci($this->simple(), $e);

            // Hard: one or two negative numbers
            if ('hard' === $this->level && \count($values) < 2 && Util::chance(0.4)) {
                $x = $x->neg();
            }

            if (!$this->neg && $x->sciParts()[1] < 0) {
                continue;
            }

            $same = \count(array_filter($values, static fn (Dec $v): bool => 0 === $v->cmp($x)));

            // Hard: the same number twice (in two notations) is allowed once
            if ($same > 1 || ($same > 0 && ('hard' !== $this->level || $twice))) {
                continue;
            }

            $twice = $twice || $same > 0;
            $card = $this->rep($x);

            if (\in_array($card, $cards, true)) {
                continue;
            }

            $values[] = $x;
            $cards[] = $card;
            $isFraction[] = false;
        }

        // Numbers below 1 also as fraction with a power of ten: 27/10'000, hard also 27/10^4
        $wanted = ['easy' => 2, 'medium' => 2, 'hard' => 3][$this->level];

        foreach (Util::shuffle(array_keys($values)) as $k) {
            if (\count(array_filter($isFraction)) >= $wanted) {
                break;
            }

            $card = $isFraction[$k] ? null : $this->decimalFraction($values[$k]);

            if (null !== $card && !\in_array($card, $cards, true)) {
                $cards[$k] = $card;
                $isFraction[$k] = true;
            }
        }

        // Not enough numbers below 1: one more simple fraction instead of a number
        if ($this->neg && 'easy' !== $this->level && \count(array_filter($isFraction)) < 2) {
            foreach (\array_slice($pool, $simple) as [$num, $den]) {
                $x = (new Dec($num))->div(new Dec($den)) ?? new Dec(1);
                $k = array_search(false, $isFraction, true);

                if (false !== $k && !array_filter($values, static fn (Dec $v): bool => 0 === $v->cmp($x))) {
                    $values[$k] = $x;
                    $cards[$k] = Util::f((string) $num, (string) $den);
                    $isFraction[$k] = true;

                    break;
                }
            }
        }

        // Always from the smallest (top) to the largest (bottom)
        $asc = true;
        $order = array_keys($values);
        usort($order, static fn (int $a, int $b): int => $values[$a]->cmp($values[$b]) * ($asc ? 1 : -1));

        // Shown in a mixed order (not already sorted)
        do {
            $shown = Util::shuffle(array_keys($values));
        } while ($shown === $order || $shown === array_reverse($order));

        $a = [
            'type' => 'sort',
            'dir' => $asc ? 'asc' : 'desc',
            'cards' => array_map(static fn (int $k): string => $cards[$k], $shown),
            'v' => array_map(static fn (int $k): string => $values[$k]->str(), $shown),
        ];
        $sorted = array_map(static fn (int $k): string => $cards[$k], $order);
        $q = $asc ? 'Ordne die Zahlen von der kleinsten zur grössten.' : 'Ordne die Zahlen von der grössten zur kleinsten.';

        return [
            'q' => $q,
            'a' => $a,
            'way' => implode($asc ? ' &lt; ' : ' &gt; ', $sorted).'<br>'.implode(' | ', array_map(static fn (int $k): string => $values[$k]->display(), $order)),
            'points' => \count($values) - 1,
            'key' => md5(json_encode($a['cards'], JSON_THROW_ON_ERROR)),
        ];
    }

    /* ---------- Helpers ---------- */

    /**
     * Expected value of a box: canonical decimal (or «<», «>», «=»).
     */
    private function box(string $value, string $show, bool $cmp = false): int
    {
        $i = \count($this->v);
        $this->v[$i] = $value;
        $this->show[$i] = $cmp ? htmlspecialchars($value) : $show;

        return $i;
    }

    private function cloze(string $q): array
    {
        $a = ['type' => 'cloze', 'items' => $this->items, 'v' => $this->v, 'show' => $this->show];

        return [
            'q' => $q,
            'a' => $a,
            'way' => implode('<br>', $this->way),
            'points' => \count($this->v),
            'key' => md5(json_encode($this->items, JSON_THROW_ON_ERROR)),
        ];
    }

    /**
     * $count different exponents of the variant, for $zero also 10^0.
     *
     * @return list<int>
     */
    private function distinctExps(int $count, bool $zero): array
    {
        $out = [];

        for ($try = 0; \count($out) < $count && $try < 200; ++$try) {
            $e = $this->rexp(self::MAX_POS[$this->level], $zero);

            if (!\in_array($e, $out, true)) {
                $out[] = $e;
            }
        }

        // Positive and negative exponents: at least one negative
        if ($this->neg && max($out) >= 0 && min($out) >= 0) {
            $out[0] = -Util::ri(1, self::MAX_NEG[$this->level]);
        }

        return $out;
    }

    /**
     * Random exponent: 1 … $max, with negative exponents half of the time also −1 … −MAX_NEG.
     */
    private function rexp(int $max, bool $zero = false): int
    {
        if ($this->neg && Util::chance(0.5)) {
            return -Util::ri(1, min($max, self::MAX_NEG[$this->level]));
        }

        return Util::ri($zero && Util::chance(0.15) ? 0 : 1, $max);
    }

    /**
     * Number in front of the power: easy one decimal (2.5), medium two (3.75), hard three (4.025).
     */
    private function mant(): string
    {
        return match ($this->level) {
            'easy' => (new Dec(Util::ri(11, 99), -1))->str(),
            'medium' => (new Dec(Util::ri(101, 999), -2))->str(),
            default => (new Dec(Util::ri(1001, 9999), -3))->str(),
        };
    }

    /**
     * Number in front of the power for comparing, ordering and mental arithmetic: easy and medium
     * at most one decimal (3 or 2.5), hard at most two (3.75).
     */
    private function simple(): string
    {
        return match ($this->level) {
            'hard' => (new Dec(Util::ri(101, 999), -2))->str(),
            default => (new Dec(Util::ri(11, 99), -1))->str(),
        };
    }

    /**
     * Negative exponent in brackets inside a sum: 3 + (−2).
     */
    private function par(int $e): string
    {
        return $e < 0 ? '('.Pow::e($e).')' : (string) $e;
    }

    /**
     * Power of ten as number: digits, words (1 Million) or fraction (1/1000).
     */
    private function numberHtml(int $e, bool $words): string
    {
        $n = Dec::pow10($e);

        if ($words && $e >= 6 && 'easy' !== $this->level && isset(self::WORDS[$e]) && Util::chance(0.35)) {
            return self::WORDS[$e];
        }

        if ($e < 0 && Util::chance(0.4)) {
            return Util::f('1', Dec::pow10(-$e)->display());
        }

        return $n->display();
    }

    /**
     * The number in one of its notations, different from $not if possible: digits,
     * power of ten, scientific, not normalized (medium, hard) or fraction 1/10^n.
     */
    /**
     * Positive number below 1 with at most three digits as fraction: 0.0027 → 27/10'000
     * (hard sometimes 27/10^4). Null for any other number.
     */
    private function decimalFraction(Dec $x): string|null
    {
        $x = $x->reduce();

        if ($x->c <= 0 || $x->q >= 0 || $x->cmp(new Dec(1)) >= 0 || $x->c > 999) {
            return null;
        }

        $den = 'hard' === $this->level && Util::chance(0.5) ? Pow::p(-$x->q) : Dec::pow10(-$x->q)->display();

        return Util::f((string) $x->c, $den);
    }

    private function rep(Dec $x, string|null $not = null): string
    {
        [$m, $e] = $x->sciParts();
        $neg = str_starts_with($m, '-');
        $abs = ltrim($m, '-');
        $options = [$x->display()];

        if ('1' === $abs) {
            $options[] = ($neg ? '−' : '').Pow::p($e);
        } else {
            $options[] = ($neg ? '−' : '').Pow::sci($abs, $e);
        }

        if ('easy' !== $this->level) {
            $shifts = array_values(array_filter([-2, -1, 1, 2], fn (int $s): bool => $this->neg || $e - $s >= 0));

            if ($shifts) {
                $s = Util::pick($shifts);
                $options[] = ($neg ? '−' : '').Pow::sci(Dec::sci($abs, $s)->str(), $e - $s);
            }
        }

        if ('1' === $abs && $e < 0 && !$neg) {
            $options[] = Util::f('1', Dec::pow10(-$e)->display());
        }

        $options = array_values(array_filter($options, static fn (string $o): bool => $o !== $not));

        return Util::pick($options ?: [$x->display()]);
    }
}
