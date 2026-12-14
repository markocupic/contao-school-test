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
 * Reads a spreadsheet formula ("=SUMME(B2:E2)*$B$1") into a syntax tree.
 *
 * Arguments are separated by ";" or ",", decimals use a point, text stands in double quotes.
 * Nodes: ['num', float], ['str', string], ['ref', ref], ['range', ref, ref], ['neg', node],
 * ['bin', op, node, node], ['fn', NAME, list<node>]. A ref is [col, row, colAbsolute, rowAbsolute].
 */
final class FormulaParser
{
    private const MAX_LENGTH = 300;

    /**
     * @var list<array{0: string, 1: mixed}>
     */
    private array $tokens = [];

    private int $pos = 0;

    /**
     * @throws FormulaError
     */
    public function parse(string $formula): array
    {
        $src = trim($formula);

        if ('' === $src || '=' !== $src[0]) {
            throw new FormulaError('noeq');
        }

        if (mb_strlen($src) > self::MAX_LENGTH) {
            throw new FormulaError('syntax');
        }

        $this->tokens = $this->tokenize(substr($src, 1));
        $this->pos = 0;

        if (!$this->tokens) {
            throw new FormulaError('incomplete');
        }

        $node = $this->comparison();

        if ($this->pos < \count($this->tokens)) {
            throw ')' === $this->tokens[$this->pos][1] ? new FormulaError('paren') : new FormulaError('unexpected', [(string) $this->tokens[$this->pos][2]]);
        }

        return $node;
    }

    /**
     * "B12" or "$B$12" as [col, row, colAbsolute, rowAbsolute], null for anything else.
     */
    public static function ref(string $text): array|null
    {
        if (!preg_match('/^(\$?)([A-Z]{1,2})(\$?)(\d{1,4})$/', strtoupper($text), $m)) {
            return null;
        }

        return [self::col($m[2]), (int) $m[4], '' !== $m[1], '' !== $m[3]];
    }

    public static function col(string $letters): int
    {
        $n = 0;

        foreach (str_split($letters) as $ch) {
            $n = $n * 26 + \ord($ch) - 64;
        }

        return $n;
    }

    public static function colName(int $n): string
    {
        $s = '';

        while ($n > 0) {
            $s = \chr(65 + ($n - 1) % 26).$s;
            $n = intdiv($n - 1, 26);
        }

        return $s;
    }

    /**
     * @return list<array{0: string, 1: mixed, 2: string}> [kind, value, source text]
     */
    private function tokenize(string $s): array
    {
        $out = [];
        $i = 0;
        $n = \strlen($s);

        while ($i < $n) {
            $rest = substr($s, $i);

            if (preg_match('/^\s+/u', $rest, $m)) {
                $i += \strlen($m[0]);
            } elseif ('"' === $rest[0]) {
                $end = strpos($rest, '"', 1);

                if (false === $end) {
                    throw new FormulaError('quote');
                }

                $out[] = ['str', substr($rest, 1, $end - 1), substr($rest, 0, $end + 1)];
                $i += $end + 1;
            } elseif (preg_match('/^\d+(\.\d+)?/', $rest, $m)) {
                $out[] = ['num', (float) $m[0], $m[0]];
                $i += \strlen($m[0]);
            } elseif (preg_match('/^\$?[A-Za-z]{1,2}\$?\d{1,4}(?![A-Za-z0-9_.])/', $rest, $m)) {
                $out[] = ['ref', self::ref($m[0]), strtoupper($m[0])];
                $i += \strlen($m[0]);
            } elseif (preg_match('/^[\p{L}_][\p{L}\d_.]*/u', $rest, $m)) {
                $out[] = ['id', mb_strtoupper($m[0]), $m[0]];
                $i += \strlen($m[0]);
            } elseif (preg_match('/^(<=|>=|<>|[-+*\/^&=<>%():;,])/', $rest, $m)) {
                $out[] = ['op', $m[0], $m[0]];
                $i += \strlen($m[0]);
            } else {
                throw new FormulaError('char', [mb_substr($rest, 0, 1)]);
            }
        }

        return $out;
    }

    private function is(string $op): bool
    {
        return isset($this->tokens[$this->pos]) && 'op' === $this->tokens[$this->pos][0] && $op === $this->tokens[$this->pos][1];
    }

    private function isAny(array $ops): bool
    {
        return isset($this->tokens[$this->pos]) && 'op' === $this->tokens[$this->pos][0] && \in_array($this->tokens[$this->pos][1], $ops, true);
    }

    private function comparison(): array
    {
        $left = $this->concat();

        while ($this->isAny(['=', '<', '>', '<=', '>=', '<>'])) {
            $op = $this->tokens[$this->pos++][1];
            $left = ['bin', $op, $left, $this->concat()];
        }

        return $left;
    }

    private function concat(): array
    {
        $left = $this->sum();

        while ($this->is('&')) {
            ++$this->pos;
            $left = ['bin', '&', $left, $this->sum()];
        }

        return $left;
    }

    private function sum(): array
    {
        $left = $this->product();

        while ($this->isAny(['+', '-'])) {
            $op = $this->tokens[$this->pos++][1];
            $left = ['bin', $op, $left, $this->product()];
        }

        return $left;
    }

    private function product(): array
    {
        $left = $this->power();

        while ($this->isAny(['*', '/'])) {
            $op = $this->tokens[$this->pos++][1];
            $left = ['bin', $op, $left, $this->power()];
        }

        return $left;
    }

    private function power(): array
    {
        $left = $this->unary();

        while ($this->is('^')) {
            ++$this->pos;
            $left = ['bin', '^', $left, $this->unary()];
        }

        return $left;
    }

    private function unary(): array
    {
        if ($this->is('-')) {
            ++$this->pos;

            return ['neg', $this->unary()];
        }

        if ($this->is('+')) {
            ++$this->pos;

            return $this->unary();
        }

        $node = $this->primary();

        while ($this->is('%')) {
            ++$this->pos;
            $node = ['bin', '/', $node, ['num', 100.0]];
        }

        return $node;
    }

    private function primary(): array
    {
        $t = $this->tokens[$this->pos] ?? null;

        if (null === $t) {
            throw new FormulaError('incomplete');
        }

        ++$this->pos;

        if ('num' === $t[0] || 'str' === $t[0]) {
            return [$t[0], $t[1]];
        }

        if ('ref' === $t[0]) {
            if (!$this->is(':')) {
                return ['ref', $t[1]];
            }

            ++$this->pos;
            $end = $this->tokens[$this->pos] ?? null;

            if (null === $end || 'ref' !== $end[0]) {
                throw new FormulaError('range');
            }

            ++$this->pos;

            return ['range', $t[1], $end[1]];
        }

        if ('id' === $t[0]) {
            if (!$this->is('(')) {
                if (\in_array($t[1], ['WAHR', 'TRUE'], true)) {
                    return ['num', 1.0];
                }

                if (\in_array($t[1], ['FALSCH', 'FALSE'], true)) {
                    return ['num', 0.0];
                }

                throw new FormulaError('word', [$t[2]]);
            }

            ++$this->pos;
            $args = [];

            if (!$this->is(')')) {
                while (true) {
                    $args[] = $this->comparison();

                    if (!$this->isAny([';', ','])) {
                        break;
                    }

                    ++$this->pos;
                }
            }

            $this->close();

            return ['fn', $t[1], $args];
        }

        if ('op' === $t[0] && '(' === $t[1]) {
            $node = $this->comparison();
            $this->close();

            return $node;
        }

        throw new FormulaError('unexpected', [(string) $t[2]]);
    }

    private function close(): void
    {
        if (!$this->is(')')) {
            throw new FormulaError('paren');
        }

        ++$this->pos;
    }
}
