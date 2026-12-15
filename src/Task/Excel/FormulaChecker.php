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
 * Grades the formula a student wrote for one cell (answer type "formula").
 *
 * Not the text counts but the result: the formula is calculated on the table and compared with
 * the solution formula, for the cell itself and for every cell it is filled down to (a missing
 * absolute reference shows there). Then again on the same table with other numbers, so a typed-in
 * result or a typed-in number instead of a cell reference does not pass.
 */
final class FormulaChecker
{
    private readonly FormulaParser $parser;

    public function __construct()
    {
        $this->parser = new FormulaParser();
    }

    /**
     * @param array $a     answer part of the task: grid (rows of raw values, from A1), pre and v (see ExcelGenerator)
     * @param int   $field index of the field in $a['v']
     *
     * @return array{ok: bool, note: string|null, value: float|int|string|null}
     */
    public function check(array $a, int $field, string|null $input): array
    {
        $input = trim((string) $input);

        if ('' === $input) {
            return ['ok' => false, 'note' => null, 'value' => null];
        }

        $v = $a['v'][$field];

        if (isset($v['format'])) {
            return (new NumberFormat())->check($v, $input);
        }

        try {
            $ast = $this->parser->parse($input);
        } catch (FormulaError $e) {
            return ['ok' => false, 'note' => $e->note(), 'value' => null];
        }

        $solution = $this->parser->parse($v['sol']);
        $targets = self::targets($v);
        $first = null;

        foreach ([false, true] as $changed) {
            $evaluator = new FormulaEvaluator();
            $sheet = new Sheet($this->cells($a, $field, $changed), $evaluator);

            foreach ($targets as [$cell, $dr]) {
                $want = FormulaEvaluator::scalar($evaluator->evaluate($solution, $sheet, $dr));

                try {
                    $got = FormulaEvaluator::scalar($evaluator->evaluate($ast, $sheet, $dr));
                } catch (FormulaError $e) {
                    return ['ok' => false, 'note' => $dr > 0 ? 'fill|'.$cell : $e->note(), 'value' => $first];
                }

                if (!$changed && 0 === $dr) {
                    $first = $got;
                }

                if (self::same($got, $want)) {
                    continue;
                }

                if ($changed) {
                    return ['ok' => false, 'note' => 'const', 'value' => $first];
                }

                if ($dr > 0) {
                    return ['ok' => false, 'note' => 'fill|'.$cell, 'value' => $first];
                }

                if (!\is_int($got) && !\is_float($got)) {
                    return ['ok' => false, 'note' => 'wrong', 'value' => $first];
                }

                // The student's result as the cell would show it; with more decimals if that looks like the solution
                $shown = ExcelFormat::format($got, (string) ($v['fmt'] ?? ''));

                if ($shown === ExcelFormat::format($want, (string) ($v['fmt'] ?? ''))) {
                    $shown = ExcelFormat::format($got, '');
                }

                return ['ok' => false, 'note' => 'value|'.$shown, 'value' => $first];
            }
        }

        // Right result, but a required function is missing
        foreach ($v['must'] ?? [] as [$regex, $name]) {
            if (!preg_match('/'.$regex.'/iu', preg_replace('/\s+/u', '', $input) ?? $input)) {
                return ['ok' => false, 'note' => 'must|'.$name, 'value' => $first];
            }
        }

        return ['ok' => true, 'note' => null, 'value' => $first];
    }

    /**
     * The values of all cells with every solution filled in (for the solution sheet).
     *
     * @return array<string, float|int|string|null> "B2" => value
     */
    public function solved(array $a): array
    {
        $evaluator = new FormulaEvaluator();
        $cells = $this->cells($a, -1, false);
        $sheet = new Sheet($cells, $evaluator);
        $out = [];

        foreach (array_keys($cells) as $key) {
            $ref = FormulaParser::ref((string) $key);
            $out[$key] = $sheet->get($ref[0], $ref[1]);
        }

        return $out;
    }

    /**
     * The cells a field stands for: its cell and the ones below it down to "fill".
     *
     * @return list<array{0: string, 1: int}> cell and its distance in rows to the first one
     */
    public static function targets(array $v): array
    {
        if (!isset($v['cell'])) {
            return [];
        }

        $from = FormulaParser::ref($v['cell']);
        $to = isset($v['fill']) ? FormulaParser::ref($v['fill']) : $from;
        $out = [];

        for ($r = $from[1]; $r <= $to[1]; ++$r) {
            $out[] = [FormulaParser::colName($from[0]).$r, $r - $from[1]];
        }

        return $out;
    }

    /**
     * Cells of the table for grading field $skip: given values, given formulas and the solutions
     * of all other fields. $changed multiplies every given number by its own factor.
     */
    private function cells(array $a, int $skip, bool $changed): array
    {
        $cells = [];

        foreach ($a['grid'] as $ri => $row) {
            foreach ($row as $ci => $value) {
                if (null === $value || '' === $value) {
                    continue;
                }

                if ($changed && (\is_int($value) || \is_float($value))) {
                    $value *= 1 + (($ri * 7 + $ci * 13) % 37 + 3) / 100;
                }

                $cells[FormulaParser::colName($ci + 1).($ri + 1)] = $value;
            }
        }

        $formulas = $a['pre'] ?? [];

        foreach ($a['v'] as $i => $v) {
            if ($i !== $skip && isset($v['sol'], $v['cell'])) {
                $formulas[] = $v;
            }
        }

        foreach ($formulas as $f) {
            $ast = $this->parser->parse($f['sol']);

            foreach (self::targets($f) as [$cell, $dr]) {
                $cells[$cell] = ['ast' => $ast, 'dr' => $dr];
            }
        }

        return $cells;
    }

    private static function same(mixed $got, mixed $want): bool
    {
        if ((\is_int($got) || \is_float($got)) && (\is_int($want) || \is_float($want))) {
            return abs($got - $want) <= 1e-7 * max(1, abs($want));
        }

        return mb_strtolower((string) ($got ?? '')) === mb_strtolower((string) ($want ?? ''));
    }
}
