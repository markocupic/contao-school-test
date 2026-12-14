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
 * A formula that cannot be read or calculated. The code names the reason (the browser shows a
 * translated note for it), the arguments fill its placeholders.
 */
final class FormulaError extends \RuntimeException
{
    /**
     * @param list<string> $args
     */
    public function __construct(
        public readonly string $reason,
        public readonly array $args = [],
    ) {
        parent::__construct($reason);
    }

    /**
     * "reason|arg|arg" for the notes of a task result.
     */
    public function note(): string
    {
        return implode('|', [$this->reason, ...array_map(static fn (string $a): string => str_replace('|', '/', $a), $this->args)]);
    }
}
