<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\TestType;

use Markocupic\ContaoSchoolTest\Task\Power\PowerGenerator;
use Markocupic\ContaoSchoolTest\Task\TaskTranslator;
use Markocupic\ContaoSchoolTest\Task\Util;

/**
 * Powers of ten and scientific notation (Arithmetik, «Zehnhoch»). Kinds and difficulty per row of
 * «Aufgaben pro Bereich»; tl_st_test.powerExponents: only positive or positive and negative
 * exponents for the whole test.
 */
final class PowerOfTenTestType implements PracticeVariantsInterface, TaskKindsInterface
{
    public const ALIAS = 'powers_of_ten';

    public const TITLES = [
        'potenz' => 'Zehnerpotenzen und Zahlen',
        'zerlegen' => 'Zerlegen in Zehnerpotenzen',
        'wiss' => 'Wissenschaftliche Schreibweise',
        'rechnen' => 'Rechnen mit Zehnerpotenzen',
        'kopf' => 'Rechnen in wissenschaftlicher Schreibweise',
        'vergleich' => 'Zahlen vergleichen',
        'ordnen' => 'Zahlen ordnen',
        'gemischt' => 'Alle Bereiche gemischt',
    ];

    public const INSTRUCTIONS = [
        'potenz' => 'Schreibe den Exponenten in das kleine Feld oben rechts. Negative Exponenten schreibst du mit Minus, zum Beispiel -3.',
        'zerlegen' => 'Schreibe die Zahl oder die fehlenden Exponenten.',
        'wiss' => 'In der wissenschaftlichen Schreibweise steht vor der Zehnerpotenz eine Zahl von 1 bis unter 10, zum Beispiel 2.5 · 10⁶ oder 3 · 10⁻⁴.',
        'rechnen' => 'Beim Multiplizieren werden die Exponenten addiert, beim Dividieren subtrahiert, beim Potenzieren multipliziert.',
        'kopf' => 'Rechne die Zahlen vor den Zehnerpotenzen und die Exponenten getrennt. Achte darauf, dass das Ergebnis in wissenschaftlicher Schreibweise steht.',
        'vergleich' => 'Tippe auf das passende Zeichen.',
        'ordnen' => 'Ziehe die Karten in die richtige Reihenfolge oder verschiebe sie mit den Pfeilen.',
        'gemischt' => 'Schreibe den Exponenten in das kleine Feld oben rechts. Negative Exponenten schreibst du mit Minus, zum Beispiel -3.',
    ];

    private readonly PowerGenerator $generator;

    public function __construct()
    {
        $this->generator = new PowerGenerator();
    }

    public function getAlias(): string
    {
        return self::ALIAS;
    }

    public function getLabel(): string
    {
        return 'Zehnerpotenzen und wissenschaftliche Schreibweise';
    }

    public function getPaletteFields(): string
    {
        return '{config_legend},powerExponents,taskCounts';
    }

    public function generate(array $test): array
    {
        $exponents = self::exponents($test['powerExponents'] ?? null);
        $sections = [];

        foreach (TaskCounts::rows($test, $this) as ['kind' => $kind, 'count' => $count, 'difficulty' => $difficulty]) {
            $sections[] = $this->section((string) $kind, $this->many((string) $kind, $difficulty, $exponents, $count));
        }

        return $sections;
    }

    public function getTaskKinds(): array
    {
        return TaskCounts::labels('powerKindsOptions', array_intersect_key(self::TITLES, array_flip(PowerGenerator::KINDS)));
    }

    public function getDefaultTaskCounts(): array
    {
        return array_fill_keys(PowerGenerator::KINDS, 1);
    }

    public function getMaxTaskCount(string|int $kind): int
    {
        return 10;
    }

    public function hasTaskDifficulty(): bool
    {
        return true;
    }

    public function getPracticeLabels(): array
    {
        return [
            'de' => 'Zehnerpotenzen',
            'fr' => 'Puissances de dix',
            'it' => 'Potenze di dieci',
            'en' => 'Powers of ten',
        ];
    }

    public function getPracticeTopics(): array
    {
        return $this->translated(self::TITLES);
    }

    public function getPracticeVariantLabel(): array
    {
        return $this->translated(['Exponenten'])[0];
    }

    public function getPracticeVariants(): array
    {
        return $this->translated(['pos' => 'Nur positive Exponenten', 'all' => 'Positive und negative Exponenten']);
    }

    public function generatePractice(string $topic, string $difficulty): array
    {
        return $this->generatePracticeVariant($topic, $difficulty, 'pos');
    }

    /**
     * Three tasks of the topic; "gemischt": three of different topics.
     */
    public function generatePracticeVariant(string $topic, string $difficulty, string $variant): array
    {
        $exponents = self::exponents($variant);

        if ('gemischt' === $topic) {
            $kinds = \array_slice(Util::shuffle(PowerGenerator::KINDS), 0, 3);

            return [$this->section('gemischt', array_map(fn (string $kind): array => $this->generator->build($kind, $difficulty, $exponents), $kinds))];
        }

        $kind = \in_array($topic, PowerGenerator::KINDS, true) ? $topic : 'potenz';

        return [$this->section($kind, $this->many($kind, $difficulty, $exponents, 3))];
    }

    public function getPracticeArea(): string
    {
        return 'arithmetik';
    }

    public function hasPracticeDifficulty(): bool
    {
        return true;
    }

    private static function exponents(mixed $value): string
    {
        return \in_array($value, PowerGenerator::EXPONENTS, true) ? $value : 'all';
    }

    private function many(string $kind, string $difficulty, string $exponents, int $count): array
    {
        $tasks = [];
        $seen = [];

        for ($i = 0; \count($tasks) < $count && $i < $count * 20; ++$i) {
            $task = $this->generator->build($kind, $difficulty, $exponents);

            if (!isset($seen[$task['key']])) {
                $seen[$task['key']] = true;
                $tasks[] = $task;
            }
        }

        return $tasks;
    }

    private function section(string $kind, array $tasks): array
    {
        return ['area' => $kind, 'title' => self::TITLES[$kind], 'instruction' => self::INSTRUCTIONS[$kind], 'tasks' => $tasks];
    }

    /**
     * @param array<string|int, string> $texts
     *
     * @return array<string|int, array<string, string>>
     */
    private function translated(array $texts): array
    {
        $translator = new TaskTranslator();
        $out = [];

        foreach ($texts as $key => $text) {
            foreach (TaskTranslator::LANGUAGES as $lang) {
                $out[$key][$lang] = $translator->text($text, $lang);
            }
        }

        return $out;
    }
}
