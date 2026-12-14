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
 * Calculates a formula tree (see FormulaParser) on a Sheet. Function names in German and English.
 *
 * $dr shifts the relative row references: the formula of F2 "filled down" to F5 has $dr = 3.
 */
final class FormulaEvaluator
{
    /**
     * English (and misspelt umlaut) names => German name.
     */
    public const ALIASES = [
        'SUM' => 'SUMME', 'AVERAGE' => 'MITTELWERT', 'COUNT' => 'ANZAHL', 'COUNTA' => 'ANZAHL2', 'PRODUCT' => 'PRODUKT',
        'ROUND' => 'RUNDEN', 'ROUNDUP' => 'AUFRUNDEN', 'ROUNDDOWN' => 'ABRUNDEN', 'MROUND' => 'VRUNDEN', 'INT' => 'GANZZAHL',
        'SQRT' => 'WURZEL', 'POWER' => 'POTENZ', 'IF' => 'WENN', 'AND' => 'UND', 'OR' => 'ODER',
        'SUMIF' => 'SUMMEWENN', 'SUMIFS' => 'SUMMEWENNS', 'AVERAGEIF' => 'MITTELWERTWENN', 'AVERAGEIFS' => 'MITTELWERTWENNS',
        'COUNTIF' => 'ZÄHLENWENN', 'COUNTIFS' => 'ZÄHLENWENNS', 'MAXIFS' => 'MAXWENNS', 'MINIFS' => 'MINWENNS',
        'RANK' => 'RANG', 'RANK.EQ' => 'RANG', 'RANG.GLEICH' => 'RANG', 'LARGE' => 'KGRÖSSTE', 'SMALL' => 'KKLEINSTE',
        'ZAEHLENWENN' => 'ZÄHLENWENN', 'ZAEHLENWENNS' => 'ZÄHLENWENNS', 'ZAHLENWENN' => 'ZÄHLENWENN', 'ZAHLENWENNS' => 'ZÄHLENWENNS',
        'KGROESSTE' => 'KGRÖSSTE',
    ];

    /**
     * German name => least number of arguments.
     */
    public const FUNCTIONS = [
        'SUMME' => 1, 'MITTELWERT' => 1, 'MIN' => 1, 'MAX' => 1, 'ANZAHL' => 1, 'ANZAHL2' => 1, 'PRODUKT' => 1,
        'RUNDEN' => 2, 'AUFRUNDEN' => 2, 'ABRUNDEN' => 2, 'VRUNDEN' => 2, 'GANZZAHL' => 1, 'ABS' => 1, 'WURZEL' => 1, 'POTENZ' => 2, 'PI' => 0,
        'WENN' => 2, 'UND' => 1, 'ODER' => 1,
        'SUMMEWENN' => 2, 'SUMMEWENNS' => 3, 'MITTELWERTWENN' => 2, 'MITTELWERTWENNS' => 3, 'ZÄHLENWENN' => 2, 'ZÄHLENWENNS' => 2,
        'MAXWENNS' => 3, 'MINWENNS' => 3, 'RANG' => 2, 'KGRÖSSTE' => 2, 'KKLEINSTE' => 2,
    ];

    private const MAX_DEPTH = 40;

    private int $depth = 0;

    /**
     * @throws FormulaError
     */
    public function evaluate(array $node, Sheet $sheet, int $dr = 0): mixed
    {
        if (++$this->depth > self::MAX_DEPTH) {
            $this->depth = 0;

            throw new FormulaError('syntax');
        }

        try {
            return $this->node($node, $sheet, $dr);
        } finally {
            --$this->depth;
        }
    }

    /**
     * First value of a range, the value itself otherwise.
     */
    public static function scalar(mixed $v): float|int|string|null
    {
        if (\is_array($v)) {
            $flat = self::flat($v);

            return $flat[0] ?? null;
        }

        return \is_bool($v) ? (int) $v : $v;
    }

    /**
     * Excel rounds half away from zero.
     */
    public static function round(float $x, int $digits, string $mode = ''): float
    {
        $f = 10 ** $digits;
        $y = abs($x) * $f;
        $r = match ($mode) {
            'up' => ceil($y - 1e-9),
            'down' => floor($y + 1e-9),
            default => floor($y + 0.5 + 1e-9),
        };

        return ($x < 0 ? -1 : 1) * $r / $f;
    }

    private function node(array $n, Sheet $sheet, int $dr): mixed
    {
        switch ($n[0]) {
            case 'num':
            case 'str':
                return $n[1];

            case 'ref':
                [$c, $r] = self::shift($n[1], $dr);

                return $r < 1 ? null : $sheet->get($c, $r);

            case 'range':
                [$c1, $r1] = self::shift($n[1], $dr);
                [$c2, $r2] = self::shift($n[2], $dr);

                if (abs($r2 - $r1) > 200 || abs($c2 - $c1) > 40) {
                    throw new FormulaError('syntax');
                }

                $rows = [];

                for ($r = min($r1, $r2); $r <= max($r1, $r2); ++$r) {
                    $row = [];

                    for ($c = min($c1, $c2); $c <= max($c1, $c2); ++$c) {
                        $row[] = $r < 1 ? null : $sheet->get($c, $r);
                    }

                    $rows[] = $row;
                }

                return $rows;

            case 'neg':
                return -self::num(self::scalar($this->evaluate($n[1], $sheet, $dr)));

            case 'bin':
                $l = self::scalar($this->evaluate($n[2], $sheet, $dr));
                $r = self::scalar($this->evaluate($n[3], $sheet, $dr));

                return $this->binary($n[1], $l, $r);

            case 'fn':
                $name = self::ALIASES[$n[1]] ?? $n[1];

                if (!isset(self::FUNCTIONS[$name])) {
                    $best = self::closest($n[1]);

                    throw new FormulaError(null === $best ? 'fn' : 'fnmean', null === $best ? [$n[1]] : [$n[1], $best]);
                }

                if (\count($n[2]) < self::FUNCTIONS[$name]) {
                    throw new FormulaError('args', [$name]);
                }

                return $this->call($name, array_map(fn (array $a): mixed => $this->evaluate($a, $sheet, $dr), $n[2]));
        }

        throw new FormulaError('syntax');
    }

    private static function shift(array $ref, int $dr): array
    {
        return [$ref[0], $ref[3] ? $ref[1] : $ref[1] + $dr];
    }

    private function binary(string $op, mixed $l, mixed $r): float|int|string
    {
        switch ($op) {
            case '+': return self::num($l) + self::num($r);
            case '-': return self::num($l) - self::num($r);
            case '*': return self::num($l) * self::num($r);
            case '/':
                if (0.0 === (float) self::num($r)) {
                    throw new FormulaError('div0');
                }

                return self::num($l) / self::num($r);
            case '^': return self::num($l) ** self::num($r);
            case '&': return (string) ($l ?? '').(string) ($r ?? '');
        }

        $a = \is_string($l) && !is_numeric($l) ? mb_strtolower($l) : self::num($l);
        $b = \is_string($r) && !is_numeric($r) ? mb_strtolower($r) : self::num($r);

        return (int) match ($op) {
            '=' => $a === $b || (!\is_string($a) && !\is_string($b) && (float) $a === (float) $b),
            '<>' => !($a === $b || (!\is_string($a) && !\is_string($b) && (float) $a === (float) $b)),
            '<' => $a < $b,
            '>' => $a > $b,
            '<=' => $a <= $b,
            default => $a >= $b,
        };
    }

    /**
     * Number of a value in a calculation: an empty cell counts as 0, text is an error.
     */
    private static function num(mixed $v): float|int
    {
        if (null === $v || '' === $v) {
            return 0;
        }

        if (\is_int($v) || \is_float($v)) {
            return $v;
        }

        if (\is_bool($v)) {
            return (int) $v;
        }

        if (\is_string($v) && is_numeric(trim($v))) {
            return (float) trim($v);
        }

        throw new FormulaError('text', [mb_substr((string) $v, 0, 30)]);
    }

    /**
     * A whole number within limits (number of digits, position in a list).
     */
    private static function int(mixed $v, int $min, int $max): int
    {
        $x = (float) self::num(self::scalar($v));

        return is_finite($x) ? (int) max($min, min($max, $x)) : 0;
    }

    /**
     * @return list<float|int|string|null>
     */
    private static function flat(array $v): array
    {
        $out = [];
        array_walk_recursive($v, static function ($x) use (&$out): void {
            $out[] = $x;
        });

        return $out;
    }

    /**
     * All numbers of the arguments; text and empty cells of ranges are skipped as in Excel.
     *
     * @return list<float|int>
     */
    private static function nums(array $args): array
    {
        return array_values(array_filter(self::flat($args), static fn ($v): bool => \is_int($v) || \is_float($v)));
    }

    private function call(string $name, array $a): mixed
    {
        switch ($name) {
            case 'SUMME': return array_sum(self::nums($a));
            case 'PRODUKT': return array_product(self::nums($a));
            case 'ANZAHL': return \count(self::nums($a));
            case 'ANZAHL2': return \count(array_filter(self::flat($a), static fn ($v): bool => null !== $v && '' !== $v));
            case 'MIN': $n = self::nums($a);

                return $n ? min($n) : 0;
            case 'MAX': $n = self::nums($a);

                return $n ? max($n) : 0;
            case 'MITTELWERT': $n = self::nums($a);

                if (!$n) {
                    throw new FormulaError('div0');
                }

                return array_sum($n) / \count($n);
            case 'RUNDEN': return self::round((float) self::num(self::scalar($a[0])), self::int($a[1], -12, 12));
            case 'AUFRUNDEN': return self::round((float) self::num(self::scalar($a[0])), self::int($a[1], -12, 12), 'up');
            case 'ABRUNDEN': return self::round((float) self::num(self::scalar($a[0])), self::int($a[1], -12, 12), 'down');
            case 'VRUNDEN': $m = (float) self::num(self::scalar($a[1]));

                return 0.0 === $m ? 0.0 : floor(self::num(self::scalar($a[0])) / $m + 0.5 + 1e-9) * $m;
            case 'GANZZAHL': return floor(self::num(self::scalar($a[0])));
            case 'ABS': return abs(self::num(self::scalar($a[0])));
            case 'WURZEL': $x = self::num(self::scalar($a[0]));

                if ($x < 0) {
                    throw new FormulaError('sqrt');
                }

                return sqrt($x);
            case 'POTENZ': return self::num(self::scalar($a[0])) ** self::num(self::scalar($a[1]));
            case 'PI': return M_PI;
            case 'WENN': return self::num(self::scalar($a[0])) ? self::scalar($a[1]) : self::scalar($a[2] ?? 0);
            case 'UND': return (int) !\in_array(false, array_map(static fn ($v): bool => (bool) self::num($v), self::flat($a)), true);
            case 'ODER': return (int) \in_array(true, array_map(static fn ($v): bool => (bool) self::num($v), self::flat($a)), true);
            case 'ZÄHLENWENNS': return \count(array_filter(self::matches($a, $name)));
            case 'ZÄHLENWENN': return \count(array_filter(self::matches(\array_slice($a, 0, 2), $name)));
            case 'SUMMEWENNS': return array_sum(self::selected($a[0], self::matches(\array_slice($a, 1), $name), $name));
            case 'SUMMEWENN': return array_sum(self::selected($a[2] ?? $a[0], self::matches(\array_slice($a, 0, 2), $name), $name));
            case 'MITTELWERTWENNS':
            case 'MITTELWERTWENN':
                $v = 'MITTELWERTWENNS' === $name
                    ? self::selected($a[0], self::matches(\array_slice($a, 1), $name), $name)
                    : self::selected($a[2] ?? $a[0], self::matches(\array_slice($a, 0, 2), $name), $name);

                if (!$v) {
                    throw new FormulaError('div0');
                }

                return array_sum($v) / \count($v);
            case 'MAXWENNS': $v = self::selected($a[0], self::matches(\array_slice($a, 1), $name), $name);

                return $v ? max($v) : 0;
            case 'MINWENNS': $v = self::selected($a[0], self::matches(\array_slice($a, 1), $name), $name);

                return $v ? min($v) : 0;
            case 'RANG':
                $x = self::num(self::scalar($a[0]));
                $asc = isset($a[2]) && 0.0 !== (float) self::num(self::scalar($a[2]));

                return 1 + \count(array_filter(self::nums([$a[1]]), static fn ($v): bool => $asc ? $v < $x - 1e-12 : $v > $x + 1e-12));
            case 'KGRÖSSTE':
            case 'KKLEINSTE':
                $n = self::nums([$a[0]]);
                'KGRÖSSTE' === $name ? rsort($n) : sort($n);

                return $n[self::int($a[1], 0, 1000) - 1] ?? 0;
        }

        throw new FormulaError('fn', [$name]);
    }

    /**
     * Pairs of range and criterion: which positions fulfil all criteria.
     *
     * @return list<bool>
     */
    private static function matches(array $pairs, string $name): array
    {
        if (\count($pairs) < 2 || 0 !== \count($pairs) % 2) {
            throw new FormulaError('pairs', [$name]);
        }

        $n = \count(self::flat([$pairs[0]]));
        $keep = array_fill(0, $n, true);

        for ($i = 0; $i < \count($pairs); $i += 2) {
            $range = self::flat([$pairs[$i]]);

            if (\count($range) !== $n) {
                throw new FormulaError('ranges', [$name]);
            }

            $test = self::criterion(self::scalar($pairs[$i + 1]));

            foreach ($range as $k => $v) {
                $keep[$k] = $keep[$k] && $test($v);
            }
        }

        return $keep;
    }

    /**
     * The numbers of $range at the positions that match.
     *
     * @return list<float|int>
     */
    private static function selected(mixed $range, array $keep, string $name): array
    {
        $values = self::flat([$range]);

        if (\count($values) !== \count($keep)) {
            throw new FormulaError('ranges', [$name]);
        }

        $out = [];

        foreach ($values as $k => $v) {
            if ($keep[$k] && (\is_int($v) || \is_float($v))) {
                $out[] = $v;
            }
        }

        return $out;
    }

    /**
     * Criterion of the …WENN functions: "w", 12, ">=4", "<>Bern".
     */
    private static function criterion(mixed $c): \Closure
    {
        if (\is_int($c) || \is_float($c)) {
            return static fn ($v): bool => (\is_int($v) || \is_float($v)) && abs($v - $c) < 1e-9;
        }

        preg_match('/^(<=|>=|<>|<|>|=)?(.*)$/su', (string) ($c ?? ''), $m);
        $op = '' === $m[1] ? '=' : $m[1];
        $raw = $m[2];

        if (is_numeric(trim($raw))) {
            $x = (float) trim($raw);

            return static function ($v) use ($op, $x): bool {
                if (!\is_int($v) && !\is_float($v)) {
                    return '<>' === $op;
                }

                return match ($op) {
                    '=' => abs($v - $x) < 1e-9,
                    '<>' => abs($v - $x) >= 1e-9,
                    '<' => $v < $x,
                    '>' => $v > $x,
                    '<=' => $v <= $x,
                    default => $v >= $x,
                };
            };
        }

        $needle = mb_strtolower($raw);

        return static fn ($v): bool => match ($op) {
            '=' => mb_strtolower((string) ($v ?? '')) === $needle,
            '<>' => mb_strtolower((string) ($v ?? '')) !== $needle,
            default => false,
        };
    }

    /**
     * A known function name that differs in at most two letters ("MITELWERT" → "MITTELWERT").
     */
    private static function closest(string $name): string|null
    {
        $best = null;
        $bestDistance = 3;

        foreach ([...array_keys(self::FUNCTIONS), ...array_keys(self::ALIASES)] as $known) {
            $d = levenshtein(self::ascii($name), self::ascii($known));

            if ($d < $bestDistance) {
                $bestDistance = $d;
                $best = $known;
            }
        }

        return $best;
    }

    private static function ascii(string $s): string
    {
        return strtr($s, ['Ä' => 'A', 'Ö' => 'O', 'Ü' => 'U']);
    }
}
