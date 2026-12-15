<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Tests\Task;

use Markocupic\ContaoSchoolTest\Task\AnswerChecker;
use Markocupic\ContaoSchoolTest\Task\Evaluator;
use Markocupic\ContaoSchoolTest\Task\Excel\ExcelFormat;
use Markocupic\ContaoSchoolTest\Task\Excel\ExcelGenerator;
use Markocupic\ContaoSchoolTest\Task\Excel\ExcelHtml;
use Markocupic\ContaoSchoolTest\Task\Excel\ExcelTexts;
use Markocupic\ContaoSchoolTest\Task\Excel\FormulaChecker;
use Markocupic\ContaoSchoolTest\Task\Excel\FormulaError;
use Markocupic\ContaoSchoolTest\Task\Excel\FormulaEvaluator;
use Markocupic\ContaoSchoolTest\Task\Excel\FormulaParser;
use Markocupic\ContaoSchoolTest\Task\Excel\NumberFormat;
use Markocupic\ContaoSchoolTest\Task\Excel\Sheet;
use Markocupic\ContaoSchoolTest\Task\SolutionRenderer;
use Markocupic\ContaoSchoolTest\Task\TaskPresenter;
use Markocupic\ContaoSchoolTest\Task\TaskTranslator;
use Markocupic\ContaoSchoolTest\TestType\ExcelFormulaTestType;
use Markocupic\ContaoSchoolTest\TestType\PracticeTestTypeInterface;
use Markocupic\ContaoSchoolTest\TestType\TaskCounts;
use PHPUnit\Framework\TestCase;

class ExcelFormulaTest extends TestCase
{
    /**
     * A1:D4 of the table the formulas are calculated on.
     */
    private const CELLS = [
        'A1' => 10, 'B1' => 4, 'C1' => 'w', 'D1' => 2.345,
        'A2' => 20, 'B2' => 5, 'C2' => 'm', 'D2' => 7.249,
        'A3' => 30, 'B3' => 6, 'C3' => 'w', 'D3' => 16.5,
        'A4' => 40, 'B4' => 7, 'C4' => 'm', 'D4' => -2.5,
    ];

    public function testFormulas(): void
    {
        $cases = [
            ['=1+2*3', 7], ['=(1+2)*3', 9], ['=2^3^2', 64], ['=-2^2', 4], ['=10%', 0.1], ['=7-2-1', 4],
            ['=A1+B1', 14], ['=a1*$b$1', 40], ['=A1/B1', 2.5], ['=A5+1', 1], ['="a"&"b"', 'ab'],
            ['=SUMME(A1:A4)', 100], ['=sum(A1:A4;B1)', 104], ['=SUMME(A1:B2)', 39], ['=SUMME(A1:A4,B1:B4)', 122],
            ['=MITTELWERT(A1:A4)', 25], ['=AVERAGE(A1:A4)', 25], ['=MIN(A1:A4)', 10], ['=MAX(B1:B4)', 7],
            ['=ANZAHL(A1:C4)', 8], ['=ANZAHL2(A1:C4)', 12], ['=PRODUKT(B1:B2)', 20],
            ['=RUNDEN(D1;2)', 2.35], ['=RUNDEN(D2;2)', 7.25], ['=RUNDEN(D3;0)', 17], ['=RUNDEN(D4;0)', -3], ['=RUNDEN(A1+5;-1)', 20],
            ['=AUFRUNDEN(D2;1)', 7.3], ['=ABRUNDEN(D2;1)', 7.2], ['=VRUNDEN(D2;0.05)', 7.25], ['=VRUNDEN(7.22;0.05)', 7.2], ['=MROUND(D3;5)', 15],
            ['=WURZEL(B1^2+3^2)', 5], ['=sqrt(16)', 4], ['=POTENZ(2;10)', 1024], ['=ABS(D4)', 2.5], ['=GANZZAHL(D2)', 7],
            ['=2*PI()', 2 * M_PI], ['=WENN(A1>5;"ja";"nein")', 'ja'], ['=WENN(A1<5;1;2)', 2], ['=UND(A1>5;B1>5)', 0], ['=ODER(A1>5;B1>5)', 1],
            ['=SUMMEWENNS(A1:A4;C1:C4;"w")', 40], ['=SUMMEWENN(C1:C4;"m";A1:A4)', 60], ['=SUMIFS(A1:A4;C1:C4;"W";B1:B4;">4")', 30],
            ['=MITTELWERTWENNS(A1:A4;C1:C4;"m")', 30], ['=MITTELWERTWENN(A1:A4;">=30")', 35],
            ['=ZÄHLENWENNS(C1:C4;"w")', 2], ['=ZAEHLENWENN(C1:C4;"w")', 2], ['=COUNTIFS(C1:C4;"m";A1:A4;">20")', 1], ['=ZÄHLENWENN(C1:C4;"<>w")', 2],
            ['=MAXWENNS(A1:A4;C1:C4;"w")', 30], ['=MINWENNS(A1:A4;C1:C4;"m")', 20],
            ['=RANG(A2;A1:A4)', 3], ['=RANG(A2;$A$1:$A$4;1)', 2], ['=RANG.GLEICH(A4;A1:A4;0)', 1], ['=KGRÖSSTE(A1:A4;2)', 30], ['=KKLEINSTE(A1:A4;1)', 10],
            ['=A1=10', 1], ['=A1<>10', 0], ['=C1="W"', 1],
        ];

        foreach ($cases as [$formula, $want]) {
            $got = $this->value($formula);

            if (\is_string($want)) {
                $this->assertSame($want, $got, $formula);
            } else {
                $this->assertEqualsWithDelta($want, $got, 1e-9, $formula);
            }
        }
    }

    public function testFillingDownShiftsRelativeRowsOnly(): void
    {
        $parser = new FormulaParser();
        $evaluator = new FormulaEvaluator();
        $sheet = new Sheet(self::CELLS, $evaluator);

        $this->assertEqualsWithDelta(15, $evaluator->evaluate($parser->parse('=A1+B2'), $sheet), 1e-9);
        $this->assertEqualsWithDelta(37, $evaluator->evaluate($parser->parse('=A1+B2'), $sheet, 2), 1e-9);
        $this->assertEqualsWithDelta(34, $evaluator->evaluate($parser->parse('=A1+$B$1'), $sheet, 2), 1e-9);
        $this->assertEqualsWithDelta(34, $evaluator->evaluate($parser->parse('=A1+B$1'), $sheet, 2), 1e-9);
        $this->assertEqualsWithDelta(36, $evaluator->evaluate($parser->parse('=A1+$B1'), $sheet, 2), 1e-9);

        // A cell with a formula is calculated when it is read; a cell that needs itself reads as empty
        $sheet = new Sheet([...self::CELLS, 'E1' => ['ast' => $parser->parse('=A1*2'), 'dr' => 0], 'E2' => ['ast' => $parser->parse('=E2+1'), 'dr' => 0]], $evaluator);
        $this->assertEqualsWithDelta(21, $evaluator->evaluate($parser->parse('=E1+1'), $sheet), 1e-9);
        $this->assertEqualsWithDelta(1, $evaluator->evaluate($parser->parse('=E2'), $sheet), 1e-9);
    }

    public function testErrors(): void
    {
        $cases = [
            'SUMME(A1:A4)' => 'noeq', '' => 'noeq', '=' => 'incomplete', '=1+' => 'incomplete', '=SUMME(A1:A4' => 'paren', '=(1+2))' => 'paren',
            '=1 2' => 'unexpected|2', '="abc' => 'quote', '=A1 # 2' => 'char|#', '=A1:' => 'range', '=SUMME(A1:A4;w)' => 'word|w',
            '=SUME(A1:A4)' => 'fnmean|SUME|SUMME', '=MITELWERT(A1:A4)' => 'fnmean|MITELWERT|MITTELWERT', '=ZAUBER(A1)' => 'fn|ZAUBER',
            '=RUNDEN(D1)' => 'args|RUNDEN', '=A1/0' => 'div0', '=A1/A9' => 'div0', '=A1+C1' => 'text|w', '=WURZEL(D4)' => 'sqrt',
            '=SUMMEWENNS(A1:A4;C1:C4)' => 'args|SUMMEWENNS', '=SUMMEWENNS(A1:A4;C1:C4;"w";B1:B4)' => 'pairs|SUMMEWENNS', '=SUMMEWENNS(A1:A4;C1:C3;"w")' => 'ranges|SUMMEWENNS',
            '=MITTELWERTWENNS(A1:A4;C1:C4;"x")' => 'div0', '=SUMME(A1:A999)' => 'syntax',
        ];

        foreach ($cases as $formula => $note) {
            try {
                $this->value((string) $formula);
                $this->fail("no error: $formula");
            } catch (FormulaError $e) {
                $this->assertSame($note, $e->note(), (string) $formula);
            }
        }
    }

    public function testFormats(): void
    {
        $this->assertSame('CHF 1’234.50', ExcelFormat::format(1234.5, 'chf'));
        $this->assertSame('12.5 %', ExcelFormat::format(0.125, 'pct1'));
        $this->assertSame('1:04:12', ExcelFormat::format((3600 + 4 * 60 + 12) / 86400, 'time'));
        $this->assertSame('3.85 m', ExcelFormat::format(3.85, 'u:m:2'));
        $this->assertSame('17', ExcelFormat::format(16.5, 'int'));
        $this->assertSame('2.3457', ExcelFormat::format(2.34567, ''));
        $this->assertSame('Total', ExcelFormat::format('Total', 'chf'));
        $this->assertSame('pct0', ExcelFormat::of(['B' => 'chf', 'B1' => 'pct0'], 'B1'));
        $this->assertSame('chf', ExcelFormat::of(['B' => 'chf', 'B1' => 'pct0'], 'B12'));
    }

    public function testEveryTaskAcceptsItsSolution(): void
    {
        $generator = new ExcelGenerator();
        $checker = new AnswerChecker();
        mt_srand(17);

        foreach (ExcelGenerator::TOPICS as $topic) {
            foreach (ExcelGenerator::LEVELS as $level) {
                for ($i = 0; $i < 60; ++$i) {
                    $task = $generator->build($topic, $level);
                    $a = $task['a'];

                    $this->assertSame('formula', $a['type']);
                    $this->assertSame(\count($a['fields']), $task['points']);
                    $this->assertCount(\count($a['fields']), $a['v']);
                    $this->assertGreaterThan(0, $task['points'], "$topic/$level");

                    $right = [];
                    $empty = [];

                    foreach ($a['v'] as $k => $v) {
                        $right[$k] = isset($v['choice']) ? (string) $v['choice'] : ($v['format'] ?? $v['sol']);
                        $empty[$k] = '';

                        // The public part never contains the solution
                        $this->assertArrayNotHasKey('sol', $a['fields'][$k]);
                        $this->assertArrayNotHasKey('choice', $a['fields'][$k]);
                    }

                    $r = $checker->check($task, $right);
                    $this->assertSame($task['points'], $r['points'], "$topic/$level ".json_encode([$right, $r['notes']], JSON_UNESCAPED_UNICODE));
                    $this->assertSame(0, $checker->check($task, $empty)['points']);
                    $this->assertSame(0, $checker->check($task, null)['points']);
                }
            }
        }
    }

    public function testEasyHasFewerFieldsThanHard(): void
    {
        $generator = new ExcelGenerator();
        mt_srand(4);

        foreach (ExcelGenerator::TOPICS as $topic) {
            $easy = $generator->build($topic, 'easy');
            $hard = $generator->build($topic, 'hard');
            $this->assertLessThan($hard['points'], $easy['points'], $topic);

            // A field that is left out shows its value in the table
            $given = 0;
            array_walk_recursive($easy['a']['sheet'], static function ($v, $k) use (&$given): void {
                $given += 't' === $k ? 1 : 0;
            });
            $this->assertGreaterThan(0, $given);
        }
    }

    public function testTheResultCountsNotTheText(): void
    {
        $checker = new FormulaChecker();
        mt_srand(8);
        $bilanz = (new ExcelGenerator())->build('bilanz', 'hard')['a'];

        // Field 0: expenses of a month (F2 to F7), field 2: total profit, field 3: share with an absolute reference (I2 to I7)
        $this->assertTrue($checker->check($bilanz, 0, '=SUMME(B2:E2)')['ok']);
        $this->assertTrue($checker->check($bilanz, 0, '= b2 + c2+D2 +e2')['ok']);
        $this->assertTrue($checker->check($bilanz, 0, '=SUM(B2:E2)')['ok']);
        $this->assertSame('value', explode('|', (string) $checker->check($bilanz, 0, '=SUMME(B2:D2)')['note'])[0]);
        $this->assertSame('value', explode('|', (string) $checker->check($bilanz, 0, '=5000')['note'])[0]);
        $this->assertTrue($checker->check($bilanz, 3, '=H2/$H$9')['ok']);
        $this->assertTrue($checker->check($bilanz, 3, '=H2/H$9')['ok']);
        $this->assertTrue($checker->check($bilanz, 3, '=H2/SUMME($H$2:$H$7)')['ok']);
        $this->assertSame('fill|I3', $checker->check($bilanz, 3, '=H2/H9')['note']);
        $this->assertSame('paren', $checker->check($bilanz, 3, '=H2/(H9')['note']);
        $this->assertNull($checker->check($bilanz, 3, '  ')['note']);

        // The right value typed in passes on these numbers only
        $total = $checker->solved($bilanz)['H9'];
        $this->assertSame('const', $checker->check($bilanz, 2, '='.$total)['note']);
        $this->assertSame('const', $checker->check($bilanz, 2, '=SUMME(H2:H7)*1+0*'.$total.'+'.$total.'-SUMME(H2:H7)')['note']);

        // A discount typed in instead of the cell reference
        $liefer = (new ExcelGenerator())->build('lieferschein', 'hard')['a'];
        $discount = $liefer['grid'][0][1];
        $this->assertTrue($checker->check($liefer, 2, '=E9*B1')['ok']);
        $this->assertSame('const', $checker->check($liefer, 2, '=E9*'.$discount)['note']);
        $this->assertTrue($checker->check($liefer, 3, '=E9*(1-B1)')['ok']);
        $this->assertTrue($checker->check($liefer, 3, '=E9-E9*B1')['ok']);

        // A required function: the rounded value alone is not enough
        $kreis = (new ExcelGenerator())->build('kreis', 'hard')['a'];
        $this->assertTrue($checker->check($kreis, 2, '=RUNDEN(2*B1*PI();1)')['ok']);
        $this->assertTrue($checker->check($kreis, 2, '=round(B2,1)')['ok']);
        $this->assertSame('value', explode('|', (string) $checker->check($kreis, 2, '=B2')['note'])[0]);
        $this->assertSame('must|RUNDEN', $checker->check($kreis, 2, '=GANZZAHL(B2*10+0.5)/10')['note']);

        // Rank: the range must be absolute, the smallest time is first
        $rang = (new ExcelGenerator())->build('rangliste', 'hard')['a'];
        $this->assertTrue($checker->check($rang, 2, '=RANG(E2;E$2:E$9;1)')['ok']);
        $this->assertFalse($checker->check($rang, 2, '=RANG(E2;E2:E9;1)')['ok']);
        $this->assertFalse($checker->check($rang, 2, '=RANG(E2;$E$2:$E$9)')['ok']);
        $this->assertTrue($checker->check($rang, 3, '=E2-KKLEINSTE($E$2:$E$9;1)')['ok']);

        // WENNS: other functions with the same result, the wrong criterion
        mt_srand(21);
        $wenns = (new ExcelGenerator())->build('wenns', 'hard')['a'];
        $this->assertTrue($checker->check($wenns, 0, '=SUMMEWENN(C2:C10;"w";D2:D10)')['ok']);
        $this->assertTrue($checker->check($wenns, 2, '=ZÄHLENWENN(C2:C10;"w")')['ok']);
        $this->assertFalse($checker->check($wenns, 3, '=MAX(D2:D10)')['ok']);
        $this->assertFalse($checker->check($wenns, 1, '=MITTELWERT(D2:D10)')['ok']);
        $this->assertSame('word|w', $checker->check($wenns, 0, '=SUMMEWENNS(D2:D10;C2:C10;w)')['note']);
    }

    public function testSanitizingAndPresenter(): void
    {
        mt_srand(5);
        $task = (new ExcelGenerator())->build('quader', 'hard');
        $sections = [['title' => 'Quader', 'instruction' => ExcelFormulaTestType::INSTRUCTION, 'tasks' => [$task]]];
        $evaluator = new Evaluator(new AnswerChecker());
        $clean = $evaluator->sanitizeAnswers($sections, ['s0t0' => [0 => ' =A2^2 ', 99 => 'x', 1 => ['a'], 4 => 2, 2 => str_repeat('=1+', 200)]]);

        $this->assertSame('=A2^2', $clean['s0t0'][0]);
        $this->assertArrayNotHasKey(99, $clean['s0t0']);
        $this->assertSame('', $clean['s0t0'][1]);
        $this->assertSame('2', $clean['s0t0'][4]);
        $this->assertSame(300, mb_strlen($clean['s0t0'][2]));

        $r = $evaluator->evaluate($sections, $clean);
        $this->assertSame(1 + (int) (2 === $task['a']['v'][4]['choice']), $r['points']);
        $this->assertSame(5, $r['max']);

        // Public: no solutions, no raw table, no values of the cells that are asked for
        foreach (TaskTranslator::LANGUAGES as $lang) {
            $a = (new TaskPresenter(new TaskTranslator()))->toPublic($sections, $lang)[0]['tasks'][0]['a'];
            $json = json_encode($a, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

            $keys = array_keys($a);
            sort($keys);
            $this->assertSame(['fields', 'sheet', 'svg', 'type'], $keys);
            $this->assertStringNotContainsString('=A2^2', $json);
            $this->assertStringNotContainsString('"s":', $json);
            $this->assertStringNotContainsString('"choice":', $json);
            $this->assertSame(['k' => 0], array_intersect_key($a['sheet'][1][2], ['k' => 1, 's' => 1, 't' => 1]));
        }

        $this->assertStringContainsString('<code>=A2^2</code>', (new SolutionRenderer())->solution($task['a']));
        $this->assertSame('<code>=A2^2</code>', (new SolutionRenderer())->tableSolutions($task['a'])[0]);
    }

    public function testPaper(): void
    {
        mt_srand(6);
        $a = (new ExcelGenerator())->build('absolut', 'hard')['a'];

        $blank = ExcelHtml::blank($a);
        $this->assertStringContainsString('<table class="xl">', $blank);
        $this->assertStringContainsString('<td class="xk">a)</td>', $blank);
        $this->assertStringContainsString('D4 bis D8', $blank);
        $this->assertStringNotContainsString('=B4*C4', $blank);

        $solution = ExcelHtml::solution($a);
        $this->assertStringContainsString('<code>=B4*C4</code>', $solution);
        $this->assertStringNotContainsString('>a)</td>', $solution);

        $evaluation = ExcelHtml::evaluation($a, [0 => '=B4*C4', 2 => '=C4*B1'], [true, false, false, false]);
        $this->assertStringContainsString('<span class="okv"><code>=B4*C4</code></span>', $evaluation);
        $this->assertStringContainsString('<s><code>=C4*B1</code></s> <b><code>=C4*$B$1</code></b>', $evaluation);
        $this->assertStringContainsString('<s>–</s>', $evaluation);

        // A choice shows the chosen option
        mt_srand(6);
        $a = (new ExcelGenerator())->build('diagramme', 'easy')['a'];
        $this->assertStringContainsString('<span class="okv">Kreisdiagramm</span>', ExcelHtml::evaluation($a, [0 => '1', 1 => '0'], [true, false]));
        $this->assertStringContainsString('<s>Gitternetzlinien</s> <b>Datenbeschriftungen</b>', ExcelHtml::evaluation($a, [0 => '1', 1 => '0'], [true, false]));
    }

    /**
     * Custom number formats: what the cell shows counts, not how the format is written.
     */
    public function testNumberFormats(): void
    {
        $this->assertSame('3.850 kg', NumberFormat::apply('0.000 "kg"', 3.85));
        $this->assertSame('CHF 45.50', NumberFormat::apply('"CHF" 0.00', 45.5));
        $this->assertSame('1’234.50 EUR', NumberFormat::apply("#'##0.00 \"EUR\"", 1234.5));
        $this->assertSame('1’234’568', NumberFormat::apply("#'##0", 1234567.5));
        $this->assertSame('13 cm³', NumberFormat::apply('0 "cm³"', 12.5));
        $this->assertSame('.5', NumberFormat::apply('#.0', 0.5));
        $this->assertSame('2.346', NumberFormat::apply('0.0##', 2.3456));
        $this->assertSame('2.5', NumberFormat::apply('0.0##', 2.5));
        $this->assertSame('007', NumberFormat::apply('000', 7));
        $this->assertSame('5 m', NumberFormat::apply('0 \\m', 5));

        $format = new NumberFormat();
        $kg = ['format' => '0.000 "kg"', 'group' => false, 'value' => 3.85];
        $eur = ['format' => "#'##0.00 \"EUR\"", 'group' => true, 'value' => 1234.5];
        $cm2 = ['format' => '0.0 "cm²"', 'group' => false, 'value' => 12.34];

        foreach (['0.000 "kg"', '0.000" kg"', ' 0.000 "kg" ', '#0.000 "kg"', "#'##0.000 \"kg\"", '0.000 "k""g"'] as $code) {
            $this->assertTrue($format->check($kg, $code)['ok'], $code);
        }

        $this->assertTrue($format->check($cm2, '0.0 "cm2"')['ok']);
        $this->assertTrue($format->check($cm2, '0.0 "cm²"')['ok']);
        $this->assertTrue($format->check($eur, '#’##0.00 "EUR"')['ok']);
        $this->assertTrue($format->check($eur, '#,##0.00 "EUR"')['ok']);

        $notes = [
            '0.000 kg' => 'fmtquote|kg',
            '0.00 cm2' => 'fmtquote|cm2',
            '"3.850 kg"' => 'fmtnone',
            '=B3&" kg"' => 'fmtformula',
            '0.000 "kg' => 'quote',
            '0.00 "kg"' => 'fmtvalue|3.85 kg',
            '0.000"kg"' => 'fmtvalue|3.850kg',
            '0.000 "Kg"' => 'fmtvalue|3.850 Kg',
            '#.000 "kg"' => 'fmtother|0.5|.500 kg',
            '0.0## "kg"' => 'fmtvalue|3.85 kg',
            '0.000 %' => 'fmtchar|%',
            '0.0.0 "kg"' => 'fmtsyntax',
            '0 "kg" 0' => 'fmtsyntax',
            "'0.000 \"kg\"" => "fmtsep|'",
        ];

        foreach ($notes as $code => $note) {
            $r = $format->check($kg, (string) $code);
            $this->assertFalse($r['ok'], (string) $code);
            $this->assertSame($note, $r['note'], (string) $code);
        }

        // The thousands separator is asked for
        $this->assertSame('fmtvalue|1234.50 EUR', $format->check($eur, '0.00 "EUR"')['note']);

        // In a task: graded as a field, the number stays in the cell, the solution only on the solution sheet
        mt_srand(4);
        $task = (new ExcelGenerator())->build('zahlenformat', 'hard');
        $a = $task['a'];
        $this->assertSame(6, $task['points']);
        $this->assertSame(['format'], array_values(array_unique(array_column($a['fields'], 'kind'))));
        $this->assertSame($a['grid'][2][1], $a['fields'][1]['raw']);
        $this->assertSame(1, $a['sheet'][2][1]['k']);
        $this->assertSame(ExcelFormat::format($a['grid'][2][1], ''), $a['sheet'][2][1]['t']);
        $this->assertStringEndsWith(' kg', $a['sheet'][2][1]['s']);

        $r = (new AnswerChecker())->check($task, ['0.00 "cm"', '0.000 kg', '', '0 "cm3"', '"CHF "0.00', '0.00 "EUR"']);
        $this->assertSame([true, false, false, true, true, false], $r['correct']);
        $this->assertSame('fmtquote|kg', $r['notes'][1]);

        $public = (new TaskPresenter())->toPublic([['title' => 'Zahlenformate', 'instruction' => ExcelFormulaTestType::INSTRUCTION_FORMAT, 'tasks' => [$task]]], 'fr')[0]['tasks'][0]['a'];
        $this->assertArrayNotHasKey('s', $public['sheet'][2][1]);
        $this->assertArrayNotHasKey('v', $public);
        $this->assertSame('Mets le nombre au format kg avec 3 décimales.', $public['fields'][1]['prompt']);
        $this->assertStringContainsString('<code>0.000 &quot;kg&quot;</code>', ExcelHtml::solution($a));
        $this->assertStringContainsString('b) '.ExcelFormat::format($a['grid'][2][1], ''), ExcelHtml::blank($a));

        $this->assertCount(1, array_filter((new ExcelFormulaTestType())->generatePractice('zahlenformat', 'easy')[0]['tasks'], static fn (array $t): bool => 2 === $t['points']));
    }

    /**
     * The browser calculates formulas to show their result (assets/js/school-test.js). Its engine is
     * checked against the same fixture by tests/js/excel-engine.test.mjs (npm test).
     */
    public function testFixtureOfTheBrowserEngine(): void
    {
        $fixture = json_decode((string) file_get_contents(\dirname(__DIR__).'/fixtures/excel-formulas.json'), true, 64, JSON_THROW_ON_ERROR);
        $parser = new FormulaParser();
        $this->assertGreaterThan(300, \count($fixture['cases']));

        foreach ($fixture['cases'] as $case) {
            $cells = [];

            foreach ($fixture['sheets'][$case['cells']] as $key => $value) {
                if ($key !== ($case['without'] ?? null)) {
                    $cells[$key] = \is_array($value) ? ['ast' => $parser->parse($value['formula']), 'dr' => $value['dr']] : $value;
                }
            }

            try {
                $evaluator = new FormulaEvaluator();
                $got = ['value' => FormulaEvaluator::scalar($evaluator->evaluate($parser->parse($case['formula']), new Sheet($cells, $evaluator), $case['dr']))];
            } catch (FormulaError $e) {
                $got = ['error' => $e->reason];
            }

            if (isset($case['error'])) {
                $this->assertSame($case['error'], $got['error'] ?? null, $case['formula']);
            } elseif (\is_int($case['value']) || \is_float($case['value'])) {
                $this->assertEqualsWithDelta($case['value'], $got['value'] ?? null, 1e-9 * max(1, abs($case['value'])), $case['formula']);
            } else {
                $this->assertSame($case['value'], $got['value'] ?? null, $case['formula']);
            }
        }

        foreach ($fixture['shown'] as $s) {
            $this->assertSame($s['shown'], ExcelFormat::format($s['v'], $s['code']), json_encode($s));
        }

        foreach ($fixture['numberFormats'] as $n) {
            try {
                $shown = NumberFormat::apply($n['code'], $n['v']);
            } catch (FormulaError) {
                $shown = null;
            }

            $this->assertSame($n['shown'], $shown, $n['code']);
        }
    }

    /**
     * What the browser needs for showing results: the values behind the given cells and the format
     * of the cells that are asked for. Nothing of it tells a solution.
     */
    public function testPublicValuesForTheResultInTheBrowser(): void
    {
        mt_srand(21);
        $generator = new ExcelGenerator();

        foreach (['bilanz', 'wenns', 'lohn', 'kreis'] as $topic) {
            foreach (['easy', 'hard'] as $level) {
                $task = $generator->build($topic, $level);
                $public = (new TaskPresenter())->toPublic([['title' => 'x', 'instruction' => 'y', 'tasks' => [$task]]], 'fr')[0]['tasks'][0]['a'];

                foreach ($public['sheet'] as $ri => $row) {
                    foreach ($row as $ci => $cell) {
                        $raw = $task['a']['grid'][$ri][$ci] ?? null;

                        if (isset($cell['k']) || isset($cell['f'])) {
                            // Asked for: no value, no solution
                            $this->assertArrayNotHasKey('v', $cell);
                            $this->assertArrayNotHasKey('s', $cell);
                            $this->assertArrayNotHasKey('t', $cell);
                        } elseif (\is_int($raw) || \is_float($raw)) {
                            $this->assertSame($raw, $cell['v']);
                        } elseif (\is_string($raw)) {
                            // A translated label keeps its German text for criteria such as "w"
                            $this->assertSame($raw, $cell['v'] ?? $cell['t']);
                        }
                    }
                }

                foreach ($public['fields'] as $i => $f) {
                    $this->assertSame((string) ($task['a']['v'][$i]['fmt'] ?? ''), $f['fmt']);
                    $this->assertArrayNotHasKey('sol', $f);
                }

                $this->assertArrayNotHasKey('grid', $public);
                $this->assertArrayNotHasKey('pre', $public);
            }
        }
    }

    /**
     * The list of functions the formula field suggests is the list the evaluator knows.
     */
    public function testSuggestedFunctionsAreTheKnownOnes(): void
    {
        $js = (string) file_get_contents(\dirname(__DIR__, 2).'/assets/js/school-test.js');
        $this->assertSame(1, preg_match('/const FX = \{(.*?)\n    \};/s', $js, $block));
        preg_match_all("/^\s+'?([A-ZÄÖÜ0-9]+)'?: \['([A-Z.]+)',/mu", $block[1], $m);

        $names = array_keys(FormulaEvaluator::FUNCTIONS);
        $suggested = $m[1];
        sort($names);
        sort($suggested);
        $this->assertSame($names, $suggested);

        foreach (array_combine($m[1], $m[2]) as $german => $english) {
            $this->assertSame($german, FormulaEvaluator::ALIASES[$english] ?? $english, $english);
        }
    }

    public function testTestType(): void
    {
        $type = new ExcelFormulaTestType();
        mt_srand(9);

        $this->assertContains('mint', PracticeTestTypeInterface::AREAS);
        $this->assertSame('mint', $type->getPracticeArea());
        $this->assertSame(ExcelGenerator::TOPICS, array_keys($type->getTaskKinds()));
        $this->assertSame([...ExcelGenerator::TOPICS, 'gemischt'], array_keys($type->getPracticeTopics()));

        // A new test: the default topics, one table each
        $sections = $type->generate([]);
        $this->assertSame(array_keys($type->getDefaultTaskCounts()), array_column($sections, 'area'));

        $sections = $type->generate([TaskCounts::FIELD => serialize([['kind' => 'wenns', 'count' => 2, 'difficulty' => 'hard'], ['kind' => 'diagramme', 'count' => 1, 'difficulty' => 'easy'], ['kind' => 'runden', 'count' => 9, 'difficulty' => 'easy']])]);
        $this->assertSame(['wenns', 'diagramme', 'runden'], array_column($sections, 'area'));
        $this->assertCount(2, $sections[0]['tasks']);
        $this->assertSame(5, $sections[0]['tasks'][0]['points']);
        $this->assertNotSame($sections[0]['tasks'][0]['key'], $sections[0]['tasks'][1]['key']);
        $this->assertSame(ExcelFormulaTestType::INSTRUCTION_CHOICE, $sections[1]['instruction']);
        $this->assertCount(4, $sections[2]['tasks']);

        // The help while typing: on by default, switched off for the whole test and visible to the browser
        $this->assertStringContainsString('excelAssist', $type->getPaletteFields());
        $this->assertArrayNotHasKey('assist', $type->generate(['excelAssist' => '1'])[0]['tasks'][0]['a']);
        $this->assertArrayNotHasKey('assist', $type->generate([])[0]['tasks'][0]['a']);
        $off = $type->generate(['excelAssist' => '']);
        $this->assertFalse($off[0]['tasks'][0]['a']['assist']);
        $this->assertFalse((new TaskPresenter())->toPublic($off)[0]['tasks'][0]['a']['assist']);

        $this->assertCount(2, $type->generatePractice('lohn', 'easy')[0]['tasks']);
        $this->assertCount(1, $type->generatePractice('diagramme', 'hard')[0]['tasks']);
        $this->assertCount(3, $type->generatePractice('gemischt', 'medium')[0]['tasks']);
        $this->assertCount(3, array_unique(array_column($type->generatePractice('gemischt', 'medium')[0]['tasks'], 'area')));
    }

    /**
     * Every text of every task has a translation: titles, instructions, questions, prompts,
     * options, labels of the tables and the hints of the solution paths.
     */
    public function testTranslations(): void
    {
        $translator = new TaskTranslator();
        $generator = new ExcelGenerator();
        // The same in German and in at least one other language, or not translated on purpose
        $same = [...ExcelGenerator::NAMES, ...ExcelGenerator::SURNAMES, ...ExcelGenerator::TOWNS, 'a', 'b', 'c', 'h', 'r', 'ha', 'G', 'M', 'O', 'V', 'w', 'm', 'AHV', 'ALV', 'PK'];
        mt_srand(12);

        foreach (['fr', 'it', 'en'] as $li => $lang) {
            foreach ([...ExcelFormulaTestType::TITLES, ExcelFormulaTestType::INSTRUCTION, ExcelFormulaTestType::INSTRUCTION_CHOICE, ExcelFormulaTestType::INSTRUCTION_FORMAT] as $text) {
                $this->assertTrue(isset(ExcelTexts::TITLES[$text]) || isset(ExcelTexts::PHRASES[$text]), "title or instruction: $text");
                $this->assertSame(ExcelTexts::TITLES[$text][$li] ?? ExcelTexts::PHRASES[$text][$li], $translator->text($text, $lang), "$lang: $text");
            }

            foreach (ExcelGenerator::TOPICS as $topic) {
                for ($i = 0; $i < 25; ++$i) {
                    $task = $generator->build($topic, 'hard');
                    $this->assertSame(ExcelTexts::PHRASES[$task['q']][$li] ?? null, $translator->question($task['q'], $lang), "$lang question: ".$task['q']);

                    foreach ($task['a']['fields'] as $f) {
                        $this->assertNotSame($f['prompt'], $translator->question($f['prompt'], $lang), "$lang prompt: ".$f['prompt']);

                        foreach ($f['options'] ?? [] as $option) {
                            if (!preg_match('/^a = [\d.]+ cm$/', $option)) {
                                $this->assertArrayHasKey($option, ExcelTexts::TITLES, "option: $option");
                            }
                        }
                    }

                    foreach ($task['a']['grid'] as $row) {
                        foreach ($row as $cell) {
                            if (\is_string($cell) && !\in_array($cell, $same, true)) {
                                $this->assertArrayHasKey($cell, ExcelTexts::TITLES, "label: $cell");
                                $this->assertSame(ExcelTexts::TITLES[$cell][$li], $translator->text($cell, $lang), "$lang label: $cell");
                            }
                        }
                    }

                    preg_match_all('#<span class="st-t">(.*?)</span>#su', $task['way'], $m);
                    $this->assertCount($task['points'], $m[1]);

                    foreach ($m[1] as $hint) {
                        $this->assertArrayHasKey($hint, ExcelTexts::PHRASES, "hint: $hint");
                    }

                    $this->assertStringNotContainsString('Die Funktion heisst', $translator->way($task['way'], $lang));
                }
            }
        }

        // The town of the task stays in the translated prompt
        $this->assertSame('Find the average wage of all men from Sursee.', $translator->question('Bestimme den Durchschnittslohn aller Männer aus Sursee.', 'en'));

        // Every entry has all three languages
        foreach ([...ExcelTexts::TITLES, ...ExcelTexts::PHRASES] as $german => $translations) {
            $this->assertCount(3, $translations, (string) $german);
            $this->assertNotContains('', $translations, (string) $german);
        }
    }

    private function value(string $formula): mixed
    {
        $evaluator = new FormulaEvaluator();

        return FormulaEvaluator::scalar($evaluator->evaluate((new FormulaParser())->parse($formula), new Sheet(self::CELLS, $evaluator)));
    }
}
