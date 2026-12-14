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
 * The cells of a table: numbers, text, or formulas (calculated when they are read).
 */
final class Sheet
{
    /**
     * @var array<string, float|int|string|null>
     */
    private array $memo = [];

    /**
     * @param array<string, float|int|string|array{ast: array, dr: int}|null> $cells "B2" => value or formula
     */
    public function __construct(
        private readonly array $cells,
        private readonly FormulaEvaluator $evaluator,
    ) {
    }

    public function get(int $col, int $row): float|int|string|null
    {
        $key = FormulaParser::colName($col).$row;

        if (\array_key_exists($key, $this->memo)) {
            return $this->memo[$key];
        }

        $v = $this->cells[$key] ?? null;

        if (\is_array($v)) {
            // A cell that needs itself reads as empty
            $this->memo[$key] = null;
            $v = FormulaEvaluator::scalar($this->evaluator->evaluate($v['ast'], $this, $v['dr']));
        }

        return $this->memo[$key] = $v;
    }
}
