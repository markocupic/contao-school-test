<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\TestType;

/**
 * Practice types with one more choice besides topic and difficulty (e.g. powers of ten: only
 * positive exponents or positive and negative ones). The practice picker shows it as a row of
 * buttons; the first variant is preselected.
 */
interface PracticeVariantsInterface extends PracticeTestTypeInterface
{
    /**
     * Heading of the choice, per language.
     *
     * @return array<string, string>
     */
    public function getPracticeVariantLabel(): array;

    /**
     * alias => labels per language, in display order (the first is the default).
     *
     * @return array<string, array<string, string>>
     */
    public function getPracticeVariants(): array;

    /**
     * Like generatePractice() with the chosen variant (one of the aliases, else the default).
     */
    public function generatePracticeVariant(string $topic, string $difficulty, string $variant): array;
}
