<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 * For the full copyright and license information,
 * please view the LICENSE file that was distributed with this source code.
 * @link https://github.com/markocupic/contao-school-test
 */

namespace Markocupic\ContaoSchoolTest\Task;

/**
 * Turns stored tasks into what the browser may see: everything except solutions and solution paths.
 */
final class TaskPresenter
{
    private const PUBLIC_ANSWER_KEYS = ['type', 'suffix', 'est', 'noWhole', 'mode', 'name', 'draw', 'fields', 'svg', 'kreuz', 'items', 'cards', 'dir', 'sheet', 'assist'];

    private readonly TaskTranslator $translator;

    public function __construct(TaskTranslator|null $translator = null)
    {
        $this->translator = $translator ?? new TaskTranslator();
    }

    /**
     * @param string $lang language chosen by the student (de, fr, it, en)
     */
    public function toPublic(array $sections, string $lang = TaskTranslator::DEFAULT): array
    {
        $t = $this->translator;
        $out = [];

        foreach ($sections as $si => $section) {
            $tasks = [];

            foreach ($section['tasks'] as $ti => $task) {
                $a = array_intersect_key($task['a'], array_flip(self::PUBLIC_ANSWER_KEYS));

                if (isset($a['suffix'])) {
                    $a['suffix'] = $t->units((string) $a['suffix'], $lang);
                }

                if (isset($a['name'])) {
                    $a['name'] = $t->text((string) $a['name'], $lang);
                }

                // Terms: decimal comma in the prompts (French, Italian)
                if ('terms' === $task['a']['type']) {
                    $a['fields'] = array_map(static fn (array $f): array => isset($f['prompt']) ? ['prompt' => $t->decimals((string) $f['prompt'], $lang)] + $f : $f, $a['fields']);
                }

                // Spreadsheet formulas: prompts, options and the labels of the table translated; the values of the cells that are asked for stay on the server
                if ('formula' === $task['a']['type']) {
                    $private = $task['a']['v'];
                    // fmt: how the cell of a formula shows its number (the browser shows the result of what is typed)
                    $a['fields'] = array_map(static fn (array $f, int $i): array => ['prompt' => $t->question((string) $f['prompt'], $lang)] + (isset($f['options']) ? ['options' => array_map(static fn (string $o): string => $t->text($o, $lang), $f['options'])] : []) + $f + ('formula' === $f['kind'] ? ['fmt' => (string) ($private[$i]['fmt'] ?? '')] : []), $a['fields'], array_keys($a['fields']));
                    $given = self::givenValues($task['a']);

                    foreach ($a['sheet'] as $ri => $row) {
                        foreach ($row as $ci => $cell) {
                            unset($cell['s']);
                            $value = $given[Excel\FormulaParser::colName($ci + 1).($ri + 1)] ?? null;

                            // v: the value behind a given cell (the number with all its decimals, a text untranslated).
                            // Cells that are asked for never get one.
                            if (!isset($cell['k']) && !isset($cell['f']) && (\is_int($value) || \is_float($value))) {
                                $cell['v'] = $value;
                            }

                            if (isset($cell['t']) && !isset($cell['n'])) {
                                $text = $t->text((string) $cell['t'], $lang);

                                if ($text !== $cell['t'] && !isset($cell['k']) && !isset($cell['f'])) {
                                    $cell['v'] = (string) $cell['t'];
                                }

                                $cell['t'] = $text;
                            }

                            $a['sheet'][$ri][$ci] = $cell;
                        }
                    }
                }

                // Angles and areas: field names and units translated, decimal comma in the sketch
                if ('angles' === $task['a']['type']) {
                    $a['fields'] = array_map(static fn (array $f): array => ['label' => $t->text((string) $f['label'], $lang), 'unit' => $t->units((string) $f['unit'], $lang)] + $f, $a['fields']);
                    $a['svg'] = $t->decimals((string) ($a['svg'] ?? ''), $lang);
                }

                // Powers of ten: number words and decimal comma in the text parts and on the cards
                if ('cloze' === $task['a']['type']) {
                    $a['items'] = self::mapText($a['items'], static fn (string $h): string => $t->decimals($t->numberWords($h, $lang), $lang));
                }

                if ('sort' === $task['a']['type']) {
                    $a['cards'] = array_map(static fn (string $h): string => $t->decimals($t->numberWords($h, $lang), $lang), $a['cards']);
                }

                if ('table' === $task['a']['type']) {
                    $a['cols'] = array_map(
                        static fn (array $c): array => array_intersect_key($c, array_flip(['ref', 'ask', 'top', 'bot', 'unit'])),
                        $task['a']['cols'],
                    );

                    // The cell that is asked for has no text
                    foreach ($a['cols'] as &$c) {
                        if (isset($c['ask'])) {
                            unset($c[$c['ask']]);
                            $c['unit'] = $t->units((string) $c['unit'], $lang);
                        }

                        foreach (['top', 'bot'] as $row) {
                            if (isset($c[$row])) {
                                $c[$row] = $t->units((string) $c[$row], $lang);
                            }
                        }
                    }
                    unset($c);
                }

                $tasks[] = [
                    'id' => self::key($si, $ti),
                    'q' => $t->question((string) $task['q'], $lang),
                    'a' => $a,
                    'points' => $task['points'] ?? 1,
                ];
            }

            $out[] = [
                'title' => $t->text((string) $section['title'], $lang),
                'instruction' => $t->text((string) $section['instruction'], $lang),
                'tasks' => $tasks,
            ];
        }

        return $out;
    }

    /**
     * The values of the cells a table shows: what is given and what the given formulas make of it.
     *
     * @return array<string, float|int|string|null> "B2" => value
     */
    private static function givenValues(array $a): array
    {
        return (new Excel\FormulaChecker())->solved([
            'v' => [],
            'grid' => $a['grid'] ?? [],
            'pre' => [...($a['pre'] ?? []), ...array_filter($a['v'] ?? [], static fn (array $v): bool => isset($v['sol'], $v['cell']))],
        ]);
    }

    /**
     * Applies $fn to every text part ("t") of cloze rows, also inside fractions.
     */
    public static function mapText(array $items, \Closure $fn): array
    {
        foreach ($items as &$row) {
            foreach ($row as &$part) {
                if (isset($part['t'])) {
                    $part['t'] = $fn((string) $part['t']);
                } elseif (isset($part['frac'])) {
                    $part['frac'] = [self::mapText([$part['frac'][0]], $fn)[0], self::mapText([$part['frac'][1]], $fn)[0]];
                }
            }
            unset($part);
        }
        unset($row);

        return $items;
    }

    public static function key(int $section, int $task): string
    {
        return 's'.$section.'t'.$task;
    }
}
