<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\TestType;

use Markocupic\ContaoSchoolTest\Task\Excel\ExcelGenerator;
use Markocupic\ContaoSchoolTest\Task\TaskTranslator;
use Markocupic\ContaoSchoolTest\Task\Util;

/**
 * Excel formulas (MINT): a small table per task, the student writes the formula of the yellow
 * cells. The server calculates every formula, also with other numbers and filled down, so
 * typed-in results and missing absolute references do not pass. Every field is worth one point.
 * Easy = basic formulas, medium = also absolute references and rounding, hard = all fields.
 */
final class ExcelFormulaTestType implements PracticeTestTypeInterface, TaskKindsInterface
{
    public const ALIAS = 'excel_formulas';

    public const TITLES = [
        'durchschnitt' => 'Durchschnitt, Maximum und Minimum',
        'figuren' => 'Rechteck und Dreieck',
        'kreis' => 'Kreis: Umfang, Fläche, Runden',
        'pythagoras' => 'Satz des Pythagoras',
        'bilanz' => 'Bilanz: Summen und Anteile',
        'runden' => 'Runden mit Funktionen',
        'lieferschein' => 'Lieferschein mit Rabatt',
        'diagramme' => 'Diagramme',
        'absolut' => 'Absoluter Bezug',
        'lohn' => 'Lohnabrechnung',
        'wenns' => 'WENNS-Funktionen',
        'rangliste' => 'Rangliste',
        'quader' => 'Quader',
        'pyramide' => 'Pyramide',
        'zahlenformat' => 'Zahlenformate',
        'gemischt' => 'Alle Themen gemischt',
    ];

    public const INSTRUCTION = 'Schreibe zu jeder gelben Zelle die Formel in das Feld. Eine Formel beginnt mit =. Argumente trennst du mit Strichpunkt, Dezimalzahlen schreibst du mit Punkt. Ein Klick auf eine Zelle fügt ihren Namen ein, Ziehen mit der Maus über mehrere Zellen einen Bereich wie B2:B10. Steht beim Feld ein Bereich wie F2 bis F7, wird deine Formel nach unten ausgefüllt.';

    public const INSTRUCTION_CHOICE = 'Wähle die richtige Antwort.';

    public const INSTRUCTION_FORMAT = 'Schreibe zu jeder gelben Zelle das benutzerdefinierte Zahlenformat in das Feld, so wie du es in Excel unter «Zellen formatieren» eintippst. Eine 0 steht für eine Ziffer, Text wie eine Einheit gehört in Anführungszeichen. Die Zelle zeigt sofort, wie die Zahl mit deinem Format aussieht.';

    private readonly ExcelGenerator $generator;

    public function __construct()
    {
        $this->generator = new ExcelGenerator();
    }

    public function getAlias(): string
    {
        return self::ALIAS;
    }

    public function getLabel(): string
    {
        return 'Excel-Formeln (Durchschnitt, Runden, absoluter Bezug, WENNS-Funktionen, Rangliste, Geometrie, Diagramme, Zahlenformate)';
    }

    public function getPaletteFields(): string
    {
        return '{config_legend},excelAssist,taskCounts';
    }

    public function generate(array $test): array
    {
        $sections = [];

        foreach (TaskCounts::rows($test, $this) as ['kind' => $kind, 'count' => $count, 'difficulty' => $difficulty]) {
            $sections[] = $this->section((string) $kind, $this->many((string) $kind, $this->difficulty($difficulty), $count));
        }

        // tl_st_test.excelAssist switched off: no help while typing (a test without the field keeps it, as Excel has it too)
        if (\array_key_exists('excelAssist', $test) && !$test['excelAssist']) {
            foreach ($sections as &$section) {
                foreach ($section['tasks'] as &$task) {
                    if ('formula' === $task['a']['type']) {
                        $task['a']['assist'] = false;
                    }
                }
                unset($task);
            }
            unset($section);
        }

        return $sections;
    }

    public function getTaskKinds(): array
    {
        return TaskCounts::labels('excelTopicsOptions', array_combine(ExcelGenerator::TOPICS, array_map(static fn (string $k): string => self::TITLES[$k], ExcelGenerator::TOPICS)));
    }

    /**
     * A new test starts with four topics, one task each.
     */
    public function getDefaultTaskCounts(): array
    {
        return ['durchschnitt' => 1, 'bilanz' => 1, 'absolut' => 1, 'wenns' => 1];
    }

    public function getMaxTaskCount(string|int $kind): int
    {
        return 4;
    }

    public function hasTaskDifficulty(): bool
    {
        return true;
    }

    public function getPracticeLabels(): array
    {
        return [
            'de' => 'Excel-Formeln',
            'fr' => 'Formules Excel',
            'it' => 'Formule di Excel',
            'en' => 'Excel formulas',
        ];
    }

    public function getPracticeTopics(): array
    {
        $translator = new TaskTranslator();
        $topics = [];

        foreach (self::TITLES as $alias => $title) {
            foreach (TaskTranslator::LANGUAGES as $lang) {
                $topics[$alias][$lang] = $translator->text($title, $lang);
            }
        }

        return $topics;
    }

    /**
     * Two tables per round (one with choices or number formats); "gemischt": three of different topics.
     */
    public function generatePractice(string $topic, string $difficulty): array
    {
        $difficulty = $this->difficulty($difficulty);

        if ('gemischt' === $topic) {
            $kinds = \array_slice(Util::shuffle(array_values(array_diff(ExcelGenerator::TOPICS, ['diagramme', 'zahlenformat']))), 0, 3);

            return [$this->section('gemischt', array_map(fn (string $kind): array => $this->generator->build($kind, $difficulty), $kinds))];
        }

        $kind = \in_array($topic, ExcelGenerator::TOPICS, true) ? $topic : ExcelGenerator::TOPICS[0];

        return [$this->section($kind, $this->many($kind, $difficulty, \in_array($kind, ['diagramme', 'zahlenformat'], true) ? 1 : 2))];
    }

    public function getPracticeArea(): string
    {
        return 'mint';
    }

    public function hasPracticeDifficulty(): bool
    {
        return true;
    }

    private function many(string $kind, string $difficulty, int $count): array
    {
        $tasks = [];
        $seen = [];

        for ($i = 0; \count($tasks) < $count && $i < $count * 20; ++$i) {
            $task = $this->generator->build($kind, $difficulty);

            if (!isset($seen[$task['key']])) {
                $seen[$task['key']] = true;
                $tasks[] = $task;
            }
        }

        return $tasks;
    }

    private function section(string $kind, array $tasks): array
    {
        return ['area' => $kind, 'title' => self::TITLES[$kind], 'instruction' => match ($kind) {
            'diagramme' => self::INSTRUCTION_CHOICE,
            'zahlenformat' => self::INSTRUCTION_FORMAT,
            default => self::INSTRUCTION,
        }, 'tasks' => $tasks];
    }

    private function difficulty(string $difficulty): string
    {
        return \in_array($difficulty, ExcelGenerator::LEVELS, true) ? $difficulty : 'medium';
    }
}
