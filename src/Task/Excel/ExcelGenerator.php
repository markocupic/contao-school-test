<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Task\Excel;

use Contao\StringUtil;
use Markocupic\ContaoSchoolTest\Task\Util as U;

/**
 * Tasks of the test type «Excel-Formeln» (MINT).
 *
 * A task is a small table with new numbers every time and several fields. A field is the formula
 * of a yellow cell (answer type "formula", graded by FormulaChecker), the custom number format of
 * a yellow cell (NumberFormat) or a choice. Every field is
 * worth one point. Easy: basic formulas; medium: also absolute references and rounding; hard: all
 * fields of the topic. Fields that are left out show their value in the table.
 *
 * Task format: a.sheet is what the student sees (formatted cells), a.fields the public and a.v the
 * private part of every field; a.grid (raw values from A1) and a.pre (given formulas) are needed
 * for grading and stay on the server.
 */
final class ExcelGenerator
{
    public const TOPICS = ['durchschnitt', 'figuren', 'kreis', 'pythagoras', 'bilanz', 'runden', 'lieferschein', 'diagramme', 'absolut', 'lohn', 'wenns', 'rangliste', 'quader', 'pyramide', 'zahlenformat'];

    public const LEVELS = ['easy', 'medium', 'hard'];

    /**
     * Invented names (not translated).
     */
    public const NAMES = ['Alina', 'Chiara', 'Dario', 'Elena', 'Fabio', 'Flurin', 'Jana', 'Jasmin', 'Levin', 'Livia', 'Loris', 'Melina', 'Nadine', 'Nico', 'Nora', 'Rafael', 'Ronja', 'Selina', 'Yanis', 'Zoe'];

    public const SURNAMES = ['Bergmann', 'Brunnmatt', 'Feldmann', 'Kirschbaum', 'Lindberg', 'Moosbach', 'Rotbach', 'Seefeld', 'Sonnberg', 'Steinegg', 'Talmann', 'Waldner', 'Wiesner'];

    public const TOWNS = ['Sursee', 'Willisau', 'Nottwil'];

    private const SVG = [
        'figuren' => '<svg class="st-xfig" viewBox="0 0 300 120" role="img" aria-label="Rechteck und Dreieck"><g fill="none" stroke="currentColor" stroke-width="2"><path d="M15 25H135V95H15Z"/><path d="M175 95H285L230 20Z M230 20V95"/></g><text x="70" y="113">a</text><text x="141" y="64">b</text><text x="226" y="113">c</text><text x="236" y="64">h</text></svg>',
        'kreis' => '<svg class="st-xfig" viewBox="0 0 160 120" role="img" aria-label="Kreis mit Radius r"><circle cx="80" cy="60" r="50" fill="none" stroke="currentColor" stroke-width="2"/><path d="M80 60L121 31" stroke="currentColor" stroke-width="2"/><circle cx="80" cy="60" r="2.5" fill="currentColor"/><text x="94" y="40">r</text></svg>',
        'pythagoras' => '<svg class="st-xfig" viewBox="0 0 200 120" role="img" aria-label="Rechtwinkliges Dreieck"><path d="M15 100H185L72 25Z" fill="none" stroke="currentColor" stroke-width="2"/><path d="M64 34L73 40L80 30" fill="none" stroke="currentColor" stroke-width="1.5"/><text x="2" y="115">A</text><text x="188" y="115">B</text><text x="66" y="18">C</text><text x="132" y="56">a</text><text x="30" y="62">b</text><text x="96" y="116">c</text></svg>',
        'quader' => '<svg class="st-xfig" viewBox="0 0 170 130" role="img" aria-label="Quader mit quadratischer Grundfläche"><path d="M30 115H95V35H30Z M95 115L125 95V15L95 35 M30 35L60 15H125" fill="none" stroke="currentColor" stroke-width="2"/><text x="58" y="129">a</text><text x="114" y="116">a</text><text x="131" y="58">h</text></svg>',
        'pyramide' => '<svg class="st-xfig" viewBox="0 0 200 130" role="img" aria-label="Pyramide"><path d="M20 100L95 122L180 96L105 10Z M95 122L105 10" fill="none" stroke="currentColor" stroke-width="2"/><path d="M20 100L115 84L180 96 M115 84L105 10" fill="none" stroke="currentColor" stroke-width="1.2" stroke-dasharray="4 4"/><path d="M105 10V98 M105 10L138 109" fill="none" stroke="currentColor" stroke-width="1.3"/><text x="93" y="80">h</text><text x="128" y="80">ha</text><text x="50" y="124">a</text><text x="142" y="121">a</text></svg>',
    ];

    private readonly FormulaChecker $checker;

    public function __construct()
    {
        $this->checker = new FormulaChecker();
    }

    public function build(string $topic, string $difficulty): array
    {
        $topic = \in_array($topic, self::TOPICS, true) ? $topic : self::TOPICS[0];
        $level = 1 + (int) array_search($difficulty, self::LEVELS, true);
        $spec = $this->{$topic}();
        $fields = [];
        $pre = $spec['pre'] ?? [];

        // Fields above the level are given: their cells show the value
        foreach ($spec['fields'] as $f) {
            if ($f['lvl'] <= $level) {
                $fields[] = $f;
            } elseif (isset($f['sol'])) {
                $pre[] = array_intersect_key($f, array_flip(['cell', 'fill', 'sol']));
            }
        }

        return $this->task($topic, $spec, $fields, $pre);
    }

    private function task(string $topic, array $spec, array $fields, array $pre): array
    {
        $width = max(array_map('count', $spec['rows']));
        $grid = array_map(static fn (array $r): array => array_pad($r, $width, null), $spec['rows']);
        $fmt = $spec['fmt'] ?? [];
        $pub = [];
        $priv = [];
        $way = [];

        foreach ($fields as $i => $f) {
            $letter = \chr(97 + $i).')';

            if (isset($f['options'])) {
                $pub[] = ['kind' => 'choice', 'prompt' => $f['prompt'], 'options' => $f['options']];
                $priv[] = ['choice' => $f['correct'], 'show' => $f['options'][$f['correct']]];
            } elseif (isset($f['format'])) {
                // The number stands in the cell; asked for is the format that shows it with its unit
                $ref = FormulaParser::ref($f['cell']);
                $value = $grid[$ref[1] - 1][$ref[0] - 1];
                $pub[] = ['kind' => 'format', 'prompt' => $f['prompt'], 'cell' => $f['cell'], 'raw' => $value];
                $priv[] = ['cell' => $f['cell'], 'format' => $f['format'], 'group' => $f['group'], 'value' => $value, 'show' => '<code>'.StringUtil::specialchars($f['format']).'</code>'];
            } else {
                $pub[] = ['kind' => 'formula', 'prompt' => $f['prompt'], 'cell' => $f['cell']] + (isset($f['fill']) ? ['fill' => $f['fill']] : []);
                $priv[] = array_intersect_key($f, array_flip(['cell', 'fill', 'sol', 'must'])) + ['fmt' => ExcelFormat::of($fmt, $f['cell']), 'show' => '<code>'.StringUtil::specialchars($f['sol']).'</code>'];
            }

            $way[] = '<li><b>'.$letter.'</b> <span class="st-t">'.$f['hint'].'</span></li>';
        }

        $a = ['type' => 'formula', 'fields' => $pub, 'v' => $priv, 'grid' => $grid, 'pre' => $pre];
        $a['sheet'] = self::sheet($a, $fmt, $spec['head'] ?? [1], $this->checker->solved(['v' => [], 'grid' => $grid, 'pre' => [...$pre, ...array_filter($priv, static fn (array $v): bool => isset($v['sol']))]]));

        if (isset(self::SVG[$topic])) {
            $a['svg'] = self::SVG[$topic];
        }

        return [
            'q' => $spec['q'],
            'key' => md5(json_encode([$topic, $grid, array_column($pub, 'prompt')], JSON_THROW_ON_ERROR)),
            'a' => $a,
            'way' => '<ol class="st-steps st-xsteps">'.implode('', $way).'</ol>',
            'points' => \count($pub),
            'area' => $topic,
        ];
    }

    /**
     * The table as the student sees it: every cell with its text; n = number (right aligned),
     * h = header, k = field whose formula belongs here, f = field that is filled down to here.
     * a.sol holds the same table with all values (solution sheet), keyed by cell.
     *
     * @return list<list<array>>
     */
    public static function sheet(array $a, array $fmt, array $head, array $solved): array
    {
        $role = [];

        foreach ($a['v'] as $i => $v) {
            foreach (FormulaChecker::targets($v) as [$cell, $dr]) {
                $role[$cell] = [0 === $dr ? 'k' : 'f', $i];
            }
        }

        $rows = [];

        foreach ($a['grid'] as $ri => $row) {
            $out = [];

            foreach ($row as $ci => $raw) {
                $key = FormulaParser::colName($ci + 1).($ri + 1);
                $cell = [];

                if (isset($role[$key])) {
                    $cell[$role[$key][0]] = $role[$key][1];
                    // The value with the solution, shown on the solution sheet only (TaskPresenter drops it)
                    $cell['s'] = ExcelFormat::format($solved[$key] ?? null, ExcelFormat::of($fmt, $key));
                    $v = $a['v'][$role[$key][1]];

                    // A number to format: the plain number, on the solution sheet with its format
                    if (isset($v['format'])) {
                        $cell['t'] = ExcelFormat::format($v['value'], '');
                        $cell['n'] = 1;
                        $cell['s'] = NumberFormat::apply($v['format'], $v['value']);
                    }
                } else {
                    $value = $solved[$key] ?? $raw;

                    if (null !== $value && '' !== $value) {
                        $cell['t'] = ExcelFormat::format($value, ExcelFormat::of($fmt, $key));

                        if (\is_int($value) || \is_float($value)) {
                            $cell['n'] = 1;
                        }
                    }
                }

                if (\in_array($ri + 1, $head, true)) {
                    $cell['h'] = 1;
                }

                $out[] = $cell;
            }

            $rows[] = $out;
        }

        return $rows;
    }

    private static function f(string $cell, string|null $fill, string $prompt, string $sol, string $hint, int $lvl, array $must = []): array
    {
        return ['cell' => $cell, 'prompt' => $prompt, 'sol' => $sol, 'hint' => $hint, 'lvl' => $lvl] + (null !== $fill ? ['fill' => $fill] : []) + ($must ? ['must' => $must] : []);
    }

    private static function n(string $cell, string $prompt, string $format, string $hint, int $lvl, bool $group = false): array
    {
        return ['cell' => $cell, 'prompt' => $prompt, 'format' => $format, 'group' => $group, 'hint' => $hint, 'lvl' => $lvl];
    }

    private static function c(string $prompt, array $options, int $correct, string $hint, int $lvl): array
    {
        return ['prompt' => $prompt, 'options' => $options, 'correct' => $correct, 'hint' => $hint, 'lvl' => $lvl];
    }

    private static function names(int $n, array $from = self::NAMES): array
    {
        return \array_slice(U::shuffle($from), 0, $n);
    }

    private function durchschnitt(): array
    {
        $rows = [['Name', 'Weitsprung']];

        foreach (self::names(8) as $name) {
            $rows[] = [$name, U::ri(310, 480) / 100];
        }

        array_push($rows, [], ['Durchschnitt', null], ['Grösster Wert', null], ['Kleinster Wert', null]);

        return [
            'q' => 'Die Tabelle zeigt die Weitsprung-Resultate einer Klasse.',
            'rows' => $rows,
            'fmt' => ['B' => 'u:m:2'],
            'fields' => [
                self::f('B11', null, 'Berechne den Durchschnitt mit einer Funktion.', '=MITTELWERT(B2:B9)', 'Die Funktion heisst MITTELWERT. In die Klammer gehört der Bereich mit allen Werten.', 1),
                self::f('B12', null, 'Bestimme den grössten Wert mit einer Funktion.', '=MAX(B2:B9)', 'Die Funktion heisst MAX.', 1),
                self::f('B13', null, 'Bestimme den kleinsten Wert mit einer Funktion.', '=MIN(B2:B9)', 'Die Funktion heisst MIN.', 2),
                self::c('Die Zahlen sollen als «3.85 m» angezeigt werden, und Excel soll damit weiterrechnen können. Wie machst du das?', ['Ich tippe «3.85 m» in die Zelle.', 'Ich stelle ein benutzerdefiniertes Zahlenformat ein: 0.00 "m"', 'Ich schreibe «m» in die Spalte daneben.', 'Ich formatiere die Zelle als Text.'], 1, 'Mit einem Zahlenformat bleibt der Inhalt eine Zahl. Mit der eingetippten Einheit wird daraus Text.', 3),
            ],
        ];
    }

    private function figuren(): array
    {
        return [
            'q' => 'Gegeben sind ein Rechteck mit den Seiten a und b und ein Dreieck mit der Grundseite c und der Höhe h.',
            'rows' => [['Rechteck', null], ['a', U::ri(6, 15)], ['b', U::ri(2, 5)], ['Umfang', null], ['Fläche', null], [], ['Dreieck', null], ['c', U::ri(6, 14)], ['h', U::ri(3, 9)], ['Fläche', null]],
            'fmt' => ['B' => 'u:cm:0', 'B5' => 'u:cm²:0', 'B10' => 'u:cm²:1'],
            'head' => [1, 7],
            'fields' => [
                self::f('B4', null, 'Berechne den Umfang des Rechtecks.', '=2*B2+2*B3', 'Umfang = 2 · a + 2 · b.', 1),
                self::f('B5', null, 'Berechne die Fläche des Rechtecks.', '=B2*B3', 'Fläche = a · b.', 1),
                self::f('B10', null, 'Berechne die Fläche des Dreiecks.', '=B8*B9/2', 'Fläche = Grundseite mal Höhe durch 2.', 2),
            ],
        ];
    }

    private function kreis(): array
    {
        $round = [['RUNDEN|ROUND', 'RUNDEN']];

        return [
            'q' => 'Gegeben ist der Radius r eines Kreises.',
            'rows' => [['r', U::ri(2, 12)], ['Umfang u', null], ['Fläche A', null], ['u gerundet', null], ['A gerundet', null]],
            'fmt' => ['B1' => 'u:cm:0', 'B2' => 'u:cm:4', 'B3' => 'u:cm²:4', 'B4' => 'u:cm:1', 'B5' => 'u:cm²:0'],
            'head' => [],
            'fields' => [
                self::f('B2', null, 'Berechne den Umfang.', '=2*B1*PI()', 'u = 2 · r · π. Die Kreiszahl schreibst du als PI().', 1),
                self::f('B3', null, 'Berechne die Fläche.', '=B1^2*PI()', 'A = r² · π. Das Quadrat schreibst du mit ^2.', 1),
                self::f('B4', null, 'Runde den Umfang mit einer Funktion auf eine Kommastelle.', '=RUNDEN(B2;1)', '=RUNDEN(Zahl; Anzahl_Stellen)', 2, $round),
                self::f('B5', null, 'Runde die Fläche mit einer Funktion auf ganze Zahlen.', '=RUNDEN(B3;0)', 'Ganze Zahlen haben 0 Stellen nach dem Komma.', 3, $round),
            ],
        ];
    }

    private function pythagoras(): array
    {
        // Hypotenuse at least 1.5 times the leg: the root stays real with the changed numbers of the check
        $leg = static fn (): int => U::ri(3, 12);
        $hyp = static fn (int $a): int => (int) ceil(1.5 * $a) + U::ri(1, 6);
        [$a1, $b1, $a2, $b3] = [$leg(), $leg(), $leg(), $leg()];

        return [
            'q' => 'Rechtwinkliges Dreieck mit den Katheten a und b und der Hypotenuse c.',
            'rows' => [['a', $a1], ['b', $b1], ['c', null], [], ['c', $hyp($a2)], ['a', $a2], ['b', null], [], ['c', $hyp($b3)], ['b', $b3], ['a', null]],
            'fmt' => ['B' => 'u:cm:2'],
            'head' => [],
            'fields' => [
                self::f('B3', null, 'Berechne die Hypotenuse c.', '=WURZEL(B1^2+B2^2)', 'c² = a² + b². Die Wurzel ziehst du mit WURZEL().', 1),
                self::f('B7', null, 'Berechne die Kathete b.', '=WURZEL(B5^2-B6^2)', 'b² = c² − a².', 2),
                self::f('B11', null, 'Berechne die Kathete a.', '=WURZEL(B9^2-B10^2)', 'a² = c² − b².', 3),
            ],
        ];
    }

    private function bilanz(): array
    {
        $rows = [['Monat', 'Einkauf', 'Material', 'Miete', 'Löhne', 'Ausgaben', 'Einnahmen', 'Gewinn', 'Anteil']];
        $rent = 100 * U::ri(8, 12);

        foreach (['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni'] as $month) {
            $buy = 10 * U::ri(150, 300);
            $material = 5 * U::ri(10, 45);
            $wages = 50 * U::ri(60, 90);
            $rows[] = [$month, $buy, $material, $rent, $wages, null, $buy + $material + $rent + $wages + 10 * U::ri(60, 280), null, null];
        }

        array_push($rows, [], ['TOTAL', null, null, null, null, null, null, null, null]);

        return [
            'q' => 'Halbjahresbilanz eines Kiosks. Alle Beträge in CHF.',
            'rows' => $rows,
            'fmt' => ['B' => 'chf', 'C' => 'chf', 'D' => 'chf', 'E' => 'chf', 'F' => 'chf', 'G' => 'chf', 'H' => 'chf', 'I' => 'pct1'],
            'fields' => [
                self::f('F2', 'F7', 'Berechne die Ausgaben pro Monat.', '=SUMME(B2:E2)', 'Zähle alle Ausgaben des Monats zusammen, am einfachsten mit SUMME.', 1),
                self::f('H2', 'H7', 'Berechne den Gewinn pro Monat.', '=G2-F2', 'Gewinn = Einnahmen minus Ausgaben.', 1),
                self::f('H9', null, 'Berechne den Gesamtgewinn.', '=SUMME(H2:H7)', 'Zähle die Spalte mit SUMME zusammen.', 2),
                self::f('I2', 'I7', 'Berechne den Anteil des Monatsgewinns am Gesamtgewinn.', '=H2/$H$9', 'Monatsgewinn durch Gesamtgewinn. Der Bezug auf den Gesamtgewinn muss beim Ausfüllen fest bleiben (absoluter Bezug mit $).', 3),
            ],
        ];
    }

    private function runden(): array
    {
        $rows = [['Zahl', '2 Stellen', 'Ganze', 'Zehner', '5 Rappen']];

        foreach ([U::ri(1000, 9999) / 1000 + U::ri(1, 9), U::ri(10000, 99999) / 1000, U::ri(100000, 999999) / 1000, U::ri(1000, 9999) / 100] as $x) {
            // No value on a rounding edge (…5 as last digit that counts)
            $rows[] = [round($x, 3) + (5 === (int) round($x * 1000) % 10 ? 0.001 : 0), null, null, null, null];
        }

        return [
            'q' => 'Runde die Zahlen in der Spalte A mit einer Funktion.',
            'rows' => $rows,
            'fmt' => ['A' => 'd3', 'B' => 'd2', 'C' => 'int', 'D' => 'int', 'E' => 'd2'],
            'fields' => [
                self::f('B2', 'B5', 'Runde auf 2 Stellen nach dem Komma.', '=RUNDEN(A2;2)', '=RUNDEN(Zahl; Anzahl_Stellen)', 1),
                self::f('C2', 'C5', 'Runde auf ganze Zahlen.', '=RUNDEN(A2;0)', 'Ganze Zahlen haben 0 Stellen nach dem Komma.', 1),
                self::f('D2', 'D5', 'Runde auf ganze Zehner.', '=RUNDEN(A2;-1)', 'Für Zehner ist die Anzahl Stellen negativ: -1.', 2),
                self::f('E2', 'E5', 'Runde auf 5 Rappen genau.', '=VRUNDEN(A2;0.05)', 'VRUNDEN rundet auf ein Vielfaches: =VRUNDEN(Zahl; 0.05).', 3),
            ],
        ];
    }

    private function lieferschein(): array
    {
        $articles = ['Geodreieck' => [180, 320], 'Bleistift' => [40, 90], 'Leuchtstift' => [150, 240], 'Radiergummi' => [80, 140], 'Heft A4' => [120, 190], 'Kugelschreiber' => [160, 280], 'Schreibblock' => [90, 150], 'Farbstift' => [20, 45]];
        $rows = [['Rabatt', U::pick([5, 10, 15, 20]) / 100], [], ['Art.-Nr.', 'Artikel', 'Menge', 'Preis', 'Total']];

        foreach (self::names(5, array_keys($articles)) as $i => $article) {
            $rows[] = [$i + 1, $article, U::ri(8, 60), 5 * U::ri(intdiv($articles[$article][0], 5), intdiv($articles[$article][1], 5)) / 100, null];
        }

        array_push($rows, [null, 'Total CHF', null, null, null], [null, 'Rabatt CHF', null, null, null], [null, 'Endpreis CHF', null, null, null]);

        return [
            'q' => 'Lieferschein einer Papeterie. Der Rabatt in B1 soll verstellbar sein.',
            'rows' => $rows,
            'fmt' => ['B1' => 'pct0', 'A' => 'int', 'C' => 'int', 'D' => 'd2', 'E' => 'd2'],
            'head' => [3],
            'fields' => [
                self::f('E4', 'E8', 'Berechne das Total pro Artikel.', '=C4*D4', 'Menge mal Preis.', 1),
                self::f('E9', null, 'Berechne das Total aller Artikel.', '=SUMME(E4:E8)', 'Zähle die Spalte mit SUMME zusammen.', 1),
                self::f('E10', null, 'Berechne den Rabatt in CHF.', '=E9*B1', 'Total mal Rabatt. Verwende den Zellbezug auf den Rabatt.', 2),
                self::f('E11', null, 'Berechne den Endpreis nach Abzug des Rabatts.', '=E9-E10', 'Endpreis = Total minus Rabatt in CHF.', 2),
            ],
        ];
    }

    private function diagramme(): array
    {
        $sports = self::names(4, ['Fussball', 'Unihockey', 'Klettern', 'Schwimmen', 'Velofahren', 'Tanzen', 'Skifahren']);
        $shares = [U::ri(28, 36), U::ri(20, 26), U::ri(14, 18), U::ri(8, 12)];
        $rows = [['Sportart', 'Anteil']];

        foreach ($sports as $i => $sport) {
            $rows[] = [$sport, $shares[$i] / 100];
        }

        $rows[] = ['Andere', (100 - array_sum($shares)) / 100];

        return [
            'q' => 'Umfrage an einer Schule: Lieblingssportarten in Prozent.',
            'rows' => $rows,
            'fmt' => ['B' => 'pct0'],
            'fields' => [
                self::c('Welches Diagramm zeigt am besten, wie sich 100 % auf die Sportarten verteilen?', ['Liniendiagramm', 'Kreisdiagramm', 'Punktdiagramm (XY)', 'Flächendiagramm'], 1, 'Ein Kreisdiagramm zeigt Anteile an einem Ganzen.', 1),
                self::c('Im Diagramm sollen die genauen Prozentwerte stehen. Was schaltest du ein?', ['Gitternetzlinien', 'Trendlinie', 'Datenbeschriftungen', 'Fehlerindikatoren'], 2, 'Datenbeschriftungen zeigen die Werte direkt im Diagramm.', 1),
                self::c('Welches Diagramm passt am besten, um die Temperatur über ein Jahr zu zeigen?', ['Kreisdiagramm', 'Liniendiagramm', 'Ringdiagramm', 'Netzdiagramm'], 1, 'Ein Liniendiagramm zeigt einen Verlauf über die Zeit.', 2),
                self::c('Welche Zellen markierst du, bevor du das Diagramm einfügst?', ['Nur die Zahlen', 'Die Sportarten und die Zahlen', 'Nur die Überschriften', 'Die ganze Tabelle samt leeren Zeilen'], 1, 'Excel braucht die Beschriftungen und die Werte.', 3),
            ],
        ];
    }

    private function absolut(): array
    {
        $products = ['Mineralwasser (Liter)' => [100, 150, [1, 1.5, 2]], 'Eistee (Liter)' => [150, 220, [0.5, 1]], 'Sandwich (Stück)' => [380, 520, [1, 2]], 'Früchtespiess (Stück)' => [180, 260, [1, 2]], 'Kuchen (Stück)' => [220, 320, [1, 1.5]], 'Pizza (Stück)' => [450, 650, [1, 2]], 'Chips (Beutel)' => [240, 360, [0.25, 0.5]]];
        $rows = [['Anzahl Gäste', U::ri(16, 32)], [], ['Produkt', 'Preis/Einheit', 'Menge/Person', 'Preis/Person', 'Total Menge', 'Total Preis']];

        foreach (self::names(5, array_keys($products)) as $product) {
            [$min, $max, $amounts] = $products[$product];
            $rows[] = [$product, 10 * U::ri(intdiv($min, 10), intdiv($max, 10)) / 100, U::pick($amounts), null, null, null];
        }

        $rows[] = ['TOTAL', null, null, null, null, null];

        return [
            'q' => 'Mengenberechnung für ein Klassenfest. Die Anzahl Gäste steht in B1.',
            'rows' => $rows,
            'fmt' => ['B1' => 'int', 'B' => 'd2', 'C' => 'd2', 'D' => 'd2', 'E' => 'd2', 'F' => 'd2'],
            'head' => [3],
            'fields' => [
                self::f('D4', 'D8', 'Berechne den Preis pro Person.', '=B4*C4', 'Preis pro Einheit mal Menge pro Person.', 1),
                self::f('F9', null, 'Berechne die Gesamtkosten.', '=SUMME(F4:F8)', 'Zähle die Spalte mit SUMME zusammen.', 1),
                self::f('E4', 'E8', 'Berechne die Menge für alle Gäste.', '=C4*$B$1', 'Menge pro Person mal Anzahl Gäste. Der Bezug auf die Anzahl Gäste muss beim Ausfüllen fest bleiben (absoluter Bezug mit $).', 2),
                self::f('F4', 'F8', 'Berechne den Preis für alle Gäste.', '=D4*$B$1', 'Preis pro Person mal Anzahl Gäste (absoluter Bezug mit $).', 2),
            ],
        ];
    }

    private function lohn(): array
    {
        $rows = [['AHV', U::pick([5.05, 5.3, 5.125]) / 100], ['ALV', U::pick([1.1, 1.5]) / 100], ['PK', U::pick([6.5, 7, 8]) / 100], [], ['Name', 'Stunden', 'Stundenlohn', 'Bruttolohn', 'Spesen', 'AHV', 'ALV', 'PK', 'Nettolohn']];

        foreach (self::names(4, self::SURNAMES) as $name) {
            $rows[] = [$name, U::ri(80, 180), U::ri(22, 38), null, 10 * U::ri(8, 45), null, null, null, null];
        }

        $rows[] = ['TOTAL', null, null, null, null, null, null, null, null];
        $rate = 'Bruttolohn mal Prozentsatz. Der Prozentsatz braucht einen absoluten Bezug mit $.';

        return [
            'q' => 'Lohnabrechnung. Die Abzüge AHV, ALV und PK werden vom Bruttolohn berechnet.',
            'rows' => $rows,
            'fmt' => ['B1' => 'pct2', 'B2' => 'pct2', 'B3' => 'pct2', 'B' => 'int', 'C' => 'chf', 'D' => 'chf', 'E' => 'chf', 'F' => 'chf', 'G' => 'chf', 'H' => 'chf', 'I' => 'chf'],
            'head' => [5],
            'fields' => [
                self::f('D6', 'D9', 'Berechne den Bruttolohn.', '=B6*C6', 'Stunden mal Stundenlohn.', 1),
                self::f('D10', null, 'Berechne das Total der Bruttolöhne.', '=SUMME(D6:D9)', 'Zähle die Spalte mit SUMME zusammen.', 1),
                self::f('F6', 'F9', 'Berechne den AHV-Abzug.', '=D6*$B$1', $rate, 2),
                self::f('G6', 'G9', 'Berechne den ALV-Abzug.', '=D6*$B$2', $rate, 2),
                self::f('H6', 'H9', 'Berechne den PK-Abzug.', '=D6*$B$3', $rate, 3),
                self::f('I6', 'I9', 'Berechne den Nettolohn: Bruttolohn minus AHV, ALV und PK, plus Spesen.', '=D6-F6-G6-H6+E6', 'Brutto minus die drei Abzüge plus Spesen.', 3),
            ],
        ];
    }

    private function wenns(): array
    {
        // Three women and two men of the town in question at least; the highest wage is a man's
        do {
            $rows = [['Name', 'Wohnort', 'Geschlecht', 'Lohn']];
            $town = U::pick(self::TOWNS);

            foreach (self::names(9, self::SURNAMES) as $name) {
                $rows[] = [$name, U::pick(self::TOWNS), U::pick(['w', 'm']), 100 * U::ri(38, 66)];
            }

            $people = \array_slice($rows, 1);
            $women = array_filter($people, static fn (array $p): bool => 'w' === $p[2]);
            $menThere = array_filter($people, static fn (array $p): bool => 'm' === $p[2] && $town === $p[1]);
            $men = array_filter($people, static fn (array $p): bool => 'm' === $p[2]);
        } while (\count($women) < 3 || \count($women) > 6 || \count($menThere) < 2 || \count($menThere) === \count($men) || max(array_column($women, 3)) >= max(array_column($men, 3)) || \count(array_unique(array_column($people, 3))) < 9);

        array_push($rows, [], ['Lohnsumme Frauen', null], ['Durchschnittslohn Frauen', null], ['Anzahl Frauen', null], ['Höchster Lohn Frauen', null], ['Durchschnittslohn Männer in einem Ort', null]);

        return [
            'q' => 'Lohnliste eines Betriebs. In der Spalte C steht das Geschlecht: w oder m.',
            'rows' => $rows,
            'fmt' => ['D' => 'chf', 'B12' => 'chf', 'B13' => 'chf', 'B14' => 'int', 'B15' => 'chf', 'B16' => 'chf'],
            'fields' => [
                self::f('B12', null, 'Bestimme die Lohnsumme aller Frauen.', '=SUMMEWENNS(D2:D10;C2:C10;"w")', '=SUMMEWENNS(Summe_Bereich; Kriterien_Bereich; Kriterium). Text steht in Anführungszeichen: "w".', 1),
                self::f('B13', null, 'Bestimme den Durchschnittslohn aller Frauen.', '=MITTELWERTWENNS(D2:D10;C2:C10;"w")', '=MITTELWERTWENNS(Mittelwert_Bereich; Kriterien_Bereich; Kriterium)', 1),
                self::f('B14', null, 'Bestimme die Anzahl der Frauen.', '=ZÄHLENWENNS(C2:C10;"w")', '=ZÄHLENWENNS(Kriterien_Bereich; Kriterium)', 2),
                self::f('B15', null, 'Bestimme den höchsten Lohn aller Frauen.', '=MAXWENNS(D2:D10;C2:C10;"w")', '=MAXWENNS(Max_Bereich; Kriterien_Bereich; Kriterium)', 2),
                self::f('B16', null, 'Bestimme den Durchschnittslohn aller Männer aus '.$town.'.', '=MITTELWERTWENNS(D2:D10;C2:C10;"m";B2:B10;"'.$town.'")', 'Zwei Kriterien: Hänge ein zweites Paar aus Bereich und Kriterium an.', 3),
            ],
        ];
    }

    private function rangliste(): array
    {
        $rows = [['Nr.', 'Name', 'Startzeit', 'Zielzeit', 'Laufzeit', 'Rückstand', 'Rang']];
        $durations = [];

        while (\count($durations) < 8) {
            $durations[U::ri(55 * 60, 68 * 60)] = true;
        }

        foreach (self::names(8) as $i => $name) {
            $start = 8 * 3600 + 30 * $i;
            $rows[] = [$i + 1, $name, $start / 86400, ($start + array_keys($durations)[$i]) / 86400, null, null, null];
        }

        array_push($rows, [], [null, 'Kürzeste Laufzeit', null, null, null, null, null]);

        return [
            'q' => 'Startliste eines Schul-Triathlons mit Start- und Zielzeit.',
            'rows' => $rows,
            'fmt' => ['A' => 'int', 'C' => 'time', 'D' => 'time', 'E' => 'time', 'F' => 'time', 'G' => 'int'],
            'fields' => [
                self::f('E2', 'E9', 'Berechne die Laufzeit.', '=D2-C2', 'Zielzeit minus Startzeit. Mit Zeiten kann Excel direkt rechnen.', 1),
                self::f('E11', null, 'Bestimme die kürzeste Laufzeit mit einer Funktion.', '=MIN(E2:E9)', 'Die Funktion heisst MIN.', 1),
                self::f('G2', 'G9', 'Berechne den Rang. Die kürzeste Laufzeit erhält Rang 1.', '=RANG(E2;$E$2:$E$9;1)', '=RANG(Zahl; Bezug; Reihenfolge). Der Bezug auf alle Laufzeiten muss absolut sein. Mit Reihenfolge 1 erhält die kleinste Zahl Rang 1.', 2),
                self::f('F2', 'F9', 'Berechne den Rückstand auf die Siegerin oder den Sieger.', '=E2-MIN($E$2:$E$9)', 'Laufzeit minus die kürzeste Laufzeit. Die kürzeste findest du mit MIN, der Bereich muss absolut sein.', 3),
            ],
        ];
    }

    private function quader(): array
    {
        $sides = [10, ...self::names(4, [4, 5, 8, 12.5, 20, 25])];
        sort($sides);
        $rows = [['a', 'h', 'G', 'M', 'O', 'V']];

        foreach ($sides as $a) {
            $rows[] = [$a, null, null, null, null, 1000];
        }

        $options = array_map(static fn (float|int $a): string => 'a = '.ExcelFormat::format($a, '').' cm', \array_slice($sides, 0, 4));

        if (!\in_array('a = 10 cm', $options, true)) {
            $options[3] = 'a = 10 cm';
        }

        return [
            'q' => 'Quader mit quadratischer Grundfläche (Seite a) und Höhe h. Alle Quader haben ein Volumen von 1000 cm³.',
            'rows' => $rows,
            'fmt' => ['A' => 'u:cm:1', 'B' => 'u:cm:2', 'C' => 'u:cm²:2', 'D' => 'u:cm²:2', 'E' => 'u:cm²:2', 'F' => 'u:cm³:0'],
            'fields' => [
                self::f('C2', 'C6', 'Berechne die Grundfläche G.', '=A2^2', 'Die Grundfläche ist ein Quadrat: a mal a.', 1),
                self::f('B2', 'B6', 'Berechne die Höhe h aus dem Volumen.', '=F2/C2', 'V = G · h, also h = V durch G.', 1),
                self::f('D2', 'D6', 'Berechne die Mantelfläche M.', '=4*A2*B2', 'Der Mantel besteht aus vier Rechtecken a mal h.', 2),
                self::f('E2', 'E6', 'Berechne die Oberfläche O.', '=2*C2+D2', 'Zwei Grundflächen plus Mantel.', 3),
                self::c('Welcher dieser Quader hat die kleinste Oberfläche?', $options, (int) array_search('a = 10 cm', $options, true), 'Der Würfel hat bei gleichem Volumen die kleinste Oberfläche.', 3),
            ],
        ];
    }

    private function pyramide(): array
    {
        $rows = [['a', 'h', 'ha', 'G', 'M', 'O', 'V']];

        for ($i = 0; $i < 4; ++$i) {
            $rows[] = [U::ri(4, 20), U::ri(3, 18), null, null, null, null, null];
        }

        return [
            'q' => 'Gerade Pyramide mit quadratischer Grundfläche (Seite a) und Höhe h. ha ist die Höhe einer Seitenfläche.',
            'rows' => $rows,
            'fmt' => ['A' => 'u:cm:0', 'B' => 'u:cm:0', 'C' => 'u:cm:2', 'D' => 'u:cm²:2', 'E' => 'u:cm²:2', 'F' => 'u:cm²:2', 'G' => 'u:cm³:2'],
            'fields' => [
                self::f('D2', 'D5', 'Berechne die Grundfläche G.', '=A2^2', 'Die Grundfläche ist ein Quadrat: a mal a.', 1),
                self::f('G2', 'G5', 'Berechne das Volumen V.', '=D2*B2/3', 'V = G · h / 3.', 1),
                self::f('C2', 'C5', 'Berechne die Höhe ha einer Seitenfläche.', '=WURZEL(B2^2+(A2/2)^2)', 'Pythagoras: ha² = h² + (a/2)².', 2),
                self::f('E2', 'E5', 'Berechne die Mantelfläche M.', '=2*A2*C2', 'Vier Dreiecke mit Grundseite a und Höhe ha.', 3),
                self::f('F2', 'F5', 'Berechne die Oberfläche O.', '=D2+E2', 'Grundfläche plus Mantel.', 3),
            ],
        ];
    }

    /**
     * Custom number formats: the unit belongs to the format, not into the cell.
     */
    private function zahlenformat(): array
    {
        $unit = 'Jede 0 steht für eine Ziffer, die immer angezeigt wird: Die Nullen nach dem Punkt bestimmen die Kommastellen. Die Einheit steht in Anführungszeichen.';
        $before = 'Der Text in Anführungszeichen steht vor den Ziffern, dazwischen ein Leerzeichen.';
        $thousands = 'Das Hochkomma zwischen # und ##0 setzt das Tausendertrennzeichen. Der Text steht in Anführungszeichen.';

        return [
            'q' => 'Die Zahlen sollen mit ihrer Einheit angezeigt werden. Excel soll damit weiterrechnen können.',
            'rows' => [
                ['Grösse', 'Zahl'],
                ['Länge', U::ri(105, 995) / 10],
                ['Gewicht', U::ri(105, 995) / 100],
                ['Fläche', U::ri(1050, 9950) / 100],
                ['Volumen', U::ri(1205, 9995) / 10],
                ['Preis', U::ri(125, 995) / 10],
                ['Umsatz', U::ri(12000, 98000) / 10],
            ],
            'fields' => [
                self::n('B2', 'Formatiere die Zahl als cm mit 2 Kommastellen.', '0.00 "cm"', $unit, 1),
                self::n('B3', 'Formatiere die Zahl als kg mit 3 Kommastellen.', '0.000 "kg"', $unit, 1),
                self::n('B4', 'Formatiere die Zahl als cm² mit 1 Kommastelle.', '0.0 "cm²"', $unit, 2),
                self::n('B5', 'Formatiere die Zahl als cm³ ohne Kommastellen.', '0 "cm³"', $unit, 2),
                self::n('B6', 'Formatiere die Zahl als Betrag mit 2 Kommastellen. CHF steht vor der Zahl.', '"CHF" 0.00', $before, 2),
                self::n('B7', 'Formatiere die Zahl als Betrag mit Tausendertrennzeichen und 2 Kommastellen. EUR steht nach der Zahl.', '#\'##0.00 "EUR"', $thousands, 3, true),
            ],
        ];
    }
}
