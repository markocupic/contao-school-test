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
 * Exact decimal number c · 10^q (c integer): no rounding errors with very large or very small
 * numbers like 0.000 000 25 or 2.4 · 10^19.
 */
final class Dec
{
    public function __construct(
        public readonly int $c,
        public readonly int $q = 0,
    ) {
    }

    /**
     * From "2.5", "-0.0034", "1200" (canonical or not). Null for anything else.
     */
    public static function parse(string $s): self|null
    {
        if (!preg_match('/^([+-]?)(\d*)(?:\.(\d*))?$/', $s, $m) || '' === $m[2].($m[3] ?? '')) {
            return null;
        }

        $digits = ltrim($m[2].($m[3] ?? ''), '0');

        if (\strlen($digits) > 17) {
            return null;
        }

        $c = (int) ('' === $digits ? '0' : $digits);

        return (new self('-' === $m[1] ? -$c : $c, -\strlen($m[3] ?? '')))->reduce();
    }

    /**
     * Student input: "1'250", "0,000 5", "−3", " 2.50 " (spaces, apostrophes, decimal comma,
     * typographic minus). Null for anything else, also for numbers in another notation.
     */
    public static function input(mixed $raw): self|null
    {
        if (!\is_string($raw) && !\is_int($raw)) {
            return null;
        }

        $s = preg_replace("/['’\\s\\x{00A0}\\x{202F}]/u", '', (string) $raw);
        $s = str_replace(['−', '–', ','], ['-', '-', '.'], $s);

        return '' === $s || '.' === $s ? null : self::parse($s);
    }

    public static function pow10(int $e): self
    {
        return new self(1, $e);
    }

    /**
     * m · 10^e with m given as decimal string.
     */
    public static function sci(string $m, int $e): self
    {
        $d = self::parse($m) ?? new self(0);

        return new self($d->c, $d->q + $e);
    }

    /**
     * Trailing zeros of c moved into q: 2500 · 10^-2 → 25 · 10^0.
     */
    public function reduce(): self
    {
        if (0 === $this->c) {
            return new self(0, 0);
        }

        $c = $this->c;
        $q = $this->q;

        while (0 === $c % 10) {
            $c = intdiv($c, 10);
            ++$q;
        }

        return new self($c, $q);
    }

    public function mul(self $o): self
    {
        return (new self($this->c * $o->c, $this->q + $o->q))->reduce();
    }

    /**
     * Exact quotient (divisor 2, 4, 5, 8, … or a divisor of c), null if not finite.
     */
    public function div(self $o): self|null
    {
        if (0 === $o->c) {
            return null;
        }

        $c = $this->c;
        $q = $this->q - $o->q;

        for ($i = 0; $i < 12; ++$i) {
            if (0 === $c % $o->c) {
                return (new self(intdiv($c, $o->c), $q))->reduce();
            }

            $c *= 10;
            --$q;
        }

        return null;
    }

    public function add(self $o): self
    {
        $q = min($this->q, $o->q);

        return (new self($this->c * 10 ** ($this->q - $q) + $o->c * 10 ** ($o->q - $q), $q))->reduce();
    }

    public function neg(): self
    {
        return new self(-$this->c, $this->q);
    }

    public function cmp(self $o): int
    {
        $q = min($this->q, $o->q);

        // Very different sizes: compare the decimal exponents (avoids overflow)
        $a = $this->sciParts();
        $b = $o->sciParts();

        if (0 !== $this->c && 0 !== $o->c && ($this->c > 0) === ($o->c > 0) && $a[1] !== $b[1]) {
            return ($a[1] <=> $b[1]) * ($this->c > 0 ? 1 : -1);
        }

        if (abs($this->q - $q) > 15 || abs($o->q - $q) > 15) {
            return ($this->float() <=> $o->float());
        }

        return $this->c * 10 ** ($this->q - $q) <=> $o->c * 10 ** ($o->q - $q);
    }

    public function float(): float
    {
        return $this->c * 10 ** $this->q;
    }

    /**
     * Canonical decimal string without exponent: "2500000", "0.00025", "-3.5".
     */
    public function str(): string
    {
        $d = $this->reduce();
        $neg = $d->c < 0;
        $digits = (string) abs($d->c);

        if ($d->q >= 0) {
            $s = $digits.str_repeat('0', $d->q);
        } else {
            $digits = str_pad($digits, -$d->q + 1, '0', STR_PAD_LEFT);
            $s = substr($digits, 0, $d->q).'.'.substr($digits, $d->q);
        }

        return ($neg && '0' !== $s ? '-' : '').$s;
    }

    /**
     * Mantissa (1 ≤ |m| < 10, as decimal string) and exponent of the scientific notation.
     *
     * @return array{0: string, 1: int}
     */
    public function sciParts(): array
    {
        $d = $this->reduce();

        if (0 === $d->c) {
            return ['0', 0];
        }

        $len = \strlen((string) abs($d->c));
        $e = $d->q + $len - 1;

        return [(new self($d->c, -($len - 1)))->str(), $e];
    }

    /**
     * Display: Swiss thousands separator from 10'000, decimals in groups of three from five
     * decimals on ("0.000 25"), minus sign "−".
     */
    public function display(): string
    {
        $s = $this->str();
        $neg = str_starts_with($s, '-');
        $s = ltrim($s, '-');
        [$int, $frac] = array_pad(explode('.', $s, 2), 2, null);

        if (\strlen($int) > 4) {
            $int = (string) preg_replace('/\B(?=(\d{3})+(?!\d))/', "'", $int);
        }

        if (null !== $frac && \strlen($frac) > 4) {
            $frac = implode("\u{202F}", str_split($frac, 3));
        }

        return ($neg ? '−' : '').$int.(null !== $frac ? '.'.$frac : '');
    }

    public function isPow10(): bool
    {
        return 1 === $this->reduce()->c;
    }
}
