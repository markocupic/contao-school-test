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
use Markocupic\ContaoSchoolTest\Task\Power\Dec;
use Markocupic\ContaoSchoolTest\Task\Power\PowerGenerator;
use Markocupic\ContaoSchoolTest\Task\Power\PowerHtml;
use Markocupic\ContaoSchoolTest\Task\SolutionRenderer;
use Markocupic\ContaoSchoolTest\Task\TaskPresenter;
use Markocupic\ContaoSchoolTest\Task\TaskTranslator;
use Markocupic\ContaoSchoolTest\TestType\PowerOfTenTestType;
use Markocupic\ContaoSchoolTest\TestType\TaskCounts;
use PHPUnit\Framework\TestCase;

class PowerOfTenTest extends TestCase
{
    public function testDecimalArithmeticIsExact(): void
    {
        $this->assertSame("0.000\u{202F}000\u{202F}01", Dec::pow10(-8)->display());
        $this->assertSame("1'000'000", Dec::pow10(6)->display());
        $this->assertSame('7820', Dec::parse('7820')->display());
        $this->assertSame('−0.0025', Dec::parse('-0.0025')->display());
        $this->assertSame(['2.5', -3], Dec::parse('0.0025')->sciParts());
        $this->assertSame(['8.635', 9], Dec::sci('8.635', 9)->sciParts());
        $this->assertSame('0.3', Dec::parse('0.1')->add(Dec::parse('0.2'))->str());
        $this->assertNull(Dec::parse('7')->div(Dec::parse('3')));
        $this->assertSame('3.25', Dec::parse('6.5')->div(Dec::parse('2'))->str());
        $this->assertSame(-1, Dec::sci('9.9', -4)->cmp(Dec::sci('1', -3)));
        $this->assertSame(0, Dec::input("1'000")->cmp(Dec::pow10(3)));
        $this->assertSame(0, Dec::input('0,000 5')->cmp(Dec::sci('5', -4)));
        $this->assertSame(0, Dec::input('−3')->cmp(Dec::parse('-3')));
        $this->assertNull(Dec::input('10^3'));
        $this->assertNull(Dec::input(''));
    }

    public function testEveryKindIsSolvableWithItsSolution(): void
    {
        $generator = new PowerGenerator();
        $checker = new AnswerChecker();

        foreach ([1, 2, 3, 4, 5, 6] as $seed) {
            mt_srand($seed);

            foreach (PowerGenerator::KINDS as $kind) {
                foreach (PowerGenerator::LEVELS as $level) {
                    foreach (PowerGenerator::EXPONENTS as $exponents) {
                        $task = $generator->build($kind, $level, $exponents);
                        $label = "$kind/$level/$exponents/$seed: ".strip_tags((string) $task['q']);
                        $a = $task['a'];

                        if ('sort' === $a['type']) {
                            $this->assertSame(\count($a['cards']) - 1, $task['points'], $label);
                            $this->assertSame(['easy' => 5, 'medium' => 6, 'hard' => 7][$level], \count($a['cards']), $label);
                            $r = $checker->check($task, PowerHtml::sorted($a));
                            $this->assertSame($task['points'], $r['points'], $label);
                            $this->assertSame(0, $checker->check($task, null)['points'], $label);
                            $this->assertNotSame(range(0, \count($a['cards']) - 1), PowerHtml::sorted($a), $label.' (already sorted)');
                            $this->assertGreaterThanOrEqual(1, substr_count(implode('', $a['cards']), 'class="fr"'), $label.' (no fraction)');
                        } else {
                            $this->assertSame('cloze', $a['type'], $label);
                            $this->assertSame(\count($a['v']), $task['points'], $label);
                            $this->assertSame(\count($a['v']), \count($a['show']), $label);

                            // Typed like a student: decimal comma, apostrophes, typographic minus
                            $answers = array_map(static fn (string $v): string => \in_array($v, ['<', '>', '='], true) ? $v : str_replace(['.', '-'], [',', '−'], $v), $a['v']);
                            $r = $checker->check($task, $answers);
                            $this->assertSame($task['points'], $r['points'], $label.' '.json_encode($a['v']));
                            $this->assertSame(0, $checker->check($task, [])['points'], $label);
                        }

                        // Only positive exponents: no negative exponent anywhere
                        if ('pos' === $exponents) {
                            $html = json_encode([$task['q'], $a['items'] ?? $a['cards'], $task['way']], JSON_UNESCAPED_UNICODE);
                            $this->assertStringNotContainsString('<sup>−', $html, $label);
                            $this->assertStringNotContainsString('10<sup>(−', $html, $label);

                            // Fractions only as improper fractions in the ordering (5/2), not as 1/1000
                            if ('cloze' === $a['type']) {
                                $this->assertStringNotContainsString('<span class=\"de\">', $html, $label);
                            }

                            foreach ($a['v'] as $v) {
                                $d = Dec::parse((string) $v);
                                $this->assertTrue(null === $d || abs($d->float()) >= 1 || 0 === $d->c || 'cloze' === $a['type'] && \strlen((string) $v) <= 3, $label.' '.$v);
                            }
                        }

                        // Easy (Niveau C): at most one decimal in front of the powers of ten
                        if ('easy' === $level && 'kopf' !== $kind) {
                            $this->assertDoesNotMatchRegularExpression('/\d\.\d\d+&#8239;·/', json_encode([$a['items'] ?? $a['cards'], $task['way']], JSON_UNESCAPED_UNICODE), $label);
                        }
                    }
                }
            }
        }
    }

    public function testSortingGivesOnePointPerNeighbouringPair(): void
    {
        $checker = new AnswerChecker();
        $task = ['a' => ['type' => 'sort', 'dir' => 'asc', 'cards' => ['a', 'b', 'c', 'd', 'e'], 'v' => ['300', '0.02', '5000', '7', '0.02']]];

        // 0.02 = 0.02 < 7 < 300 < 5000: equal numbers in either order
        $this->assertSame(4, $checker->check($task, [1, 4, 3, 0, 2])['points']);
        $this->assertSame(4, $checker->check($task, [4, 1, 3, 0, 2])['points']);
        $this->assertSame(3, $checker->check($task, [1, 4, 0, 3, 2])['points']);
        $this->assertSame(1, $checker->check($task, [2, 0, 3, 1, 4])['points']);
        $this->assertSame(0, $checker->check($task, [0, 1, 2])['points']);
        $this->assertSame(0, $checker->check($task, [0, 0, 1, 2, 3])['points']);
        $this->assertSame(0, $checker->check($task, null)['points']);
        $this->assertSame(4, $checker->check($task, ['1', '4', '3', '0', '2'])['points']);

        $task['a']['dir'] = 'desc';
        $this->assertSame(4, $checker->check($task, [2, 0, 3, 1, 4])['points']);
        $this->assertSame([2, 0, 3, 1, 4], PowerHtml::sorted($task['a']));
    }

    public function testCompareBoxesNeedTheExactSign(): void
    {
        $checker = new AnswerChecker();
        $task = ['a' => ['type' => 'cloze', 'items' => [], 'v' => ['<', '=', '2.5', '-3']]];

        $this->assertSame([true, true, true, true], $checker->check($task, ['<', '=', '2,50', '−3'])['correct']);
        $this->assertSame([false, false, false, false], $checker->check($task, ['&lt;', '', '25', '3'])['correct']);
    }

    public function testStudentSeesNoSolution(): void
    {
        mt_srand(11);
        $type = new PowerOfTenTestType();
        $counts = array_fill_keys(array_keys($type->getTaskKinds()), 2);
        $sections = $type->generate(['taskCounts' => TaskCounts::toRows($counts, 'hard'), 'powerExponents' => 'all']);
        $this->assertCount(7, $sections);

        foreach (['de', 'fr', 'en'] as $lang) {
            $public = (new TaskPresenter())->toPublic($sections, $lang);

            foreach ($public as $section) {
                $this->assertNotSame('', $section['title']);

                foreach ($section['tasks'] as $task) {
                    $this->assertArrayNotHasKey('v', $task['a']);
                    $this->assertArrayNotHasKey('show', $task['a']);
                    $this->assertTrue(isset($task['a']['items']) || isset($task['a']['cards']));

                    if ('fr' === $lang) {
                        $this->assertDoesNotMatchRegularExpression('/\d\.\d/', json_encode($task['a']['items'] ?? $task['a']['cards'], JSON_UNESCAPED_UNICODE), $task['q']);
                        $this->assertStringNotContainsString('Ergänze', $task['q']);
                    }
                }
            }
        }

        // Evaluation of a whole test, sanitized answers
        $evaluator = new Evaluator(new AnswerChecker());
        $answers = ['s0t0' => ['0' => '3', '1' => str_repeat('9', 100)], 's6t0' => [0, 1, 'x']];
        $clean = $evaluator->sanitizeAnswers($sections, $answers);
        $this->assertSame([], $clean['s6t0']);
        $this->assertLessThan(41, mb_strlen($clean['s0t0']['1']));
        $result = $evaluator->evaluate($sections, $clean);
        $this->assertSame(array_sum(array_map(static fn (array $s): int => array_sum(array_column($s['tasks'], 'points')), $sections)), $result['max']);
    }

    public function testNumberWordsAndSolutionHtml(): void
    {
        $t = new TaskTranslator();
        $this->assertSame('100 milliards = 10<sup>11</sup>', $t->numberWords('100 Milliarden = 10<sup>11</sup>', 'fr'));
        $this->assertSame('1 billion', $t->numberWords('1 Milliarde', 'en'));
        $this->assertSame("1'000'000 Millionen", $t->numberWords("1'000'000 Millionen", 'de'));

        $a = ['type' => 'cloze', 'items' => [[['t' => '1000 = 10'], ['in' => 0, 'sup' => true, 'w' => 's']], [['t' => '10<sup>−3</sup> = '], ['frac' => [[['t' => '1']], [['in' => 1, 'sup' => false, 'w' => 'l']]]]]], 'v' => ['3', '1000'], 'show' => ['3', '1000']];
        $html = (new SolutionRenderer())->solution($a);
        $this->assertStringContainsString('10<sup><b>3</b></sup>', $html);
        $this->assertStringContainsString('<span class="de"><b>1000</b></span>', $html);
        $this->assertSame(['3', '1000'], (new SolutionRenderer())->tableSolutions($a));

        $eval = PowerHtml::evaluation($a, ['0' => '3', '1' => '100'], [true, false]);
        $this->assertStringContainsString('<span class="okv">3</span>', $eval);
        $this->assertStringContainsString('<s>100</s>', $eval);
    }

    public function testAllTextsAreTranslated(): void
    {
        $t = new TaskTranslator();
        $texts = [...array_values(PowerOfTenTestType::TITLES), ...array_values(PowerOfTenTestType::INSTRUCTIONS)];

        foreach ($texts as $text) {
            foreach (['fr', 'it', 'en'] as $lang) {
                $this->assertNotSame($text, $t->text($text, $lang), $lang.': '.$text);
            }
        }

        mt_srand(4);
        $generator = new PowerGenerator();

        foreach (PowerGenerator::KINDS as $kind) {
            foreach (PowerGenerator::LEVELS as $level) {
                $q = (string) $generator->build($kind, $level)['q'];

                foreach (['fr', 'it', 'en'] as $lang) {
                    $this->assertNotSame($q, $t->question($q, $lang), $lang.': '.$q);
                }
            }
        }
    }

    public function testPracticeVariants(): void
    {
        mt_srand(3);
        $type = new PowerOfTenTestType();
        $this->assertSame(['pos', 'all'], array_keys($type->getPracticeVariants()));
        $this->assertSame('Positive exponents only', $type->getPracticeVariants()['pos']['en']);

        foreach (array_keys($type->getPracticeTopics()) as $topic) {
            $sections = $type->generatePracticeVariant($topic, 'easy', 'pos');
            $this->assertCount(3, $sections[0]['tasks'], $topic);
            $this->assertStringNotContainsString('<sup>−', json_encode($sections, JSON_UNESCAPED_UNICODE), $topic);
        }
    }
}
