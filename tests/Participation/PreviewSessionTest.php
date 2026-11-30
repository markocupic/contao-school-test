<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Tests\Participation;

use Markocupic\ContaoSchoolTest\Grading\GradeCalculator;
use Markocupic\ContaoSchoolTest\Participation\ParticipationStatus;
use Markocupic\ContaoSchoolTest\Participation\PreviewSession;
use Markocupic\ContaoSchoolTest\Task\AnswerChecker;
use Markocupic\ContaoSchoolTest\Task\Evaluator;
use Markocupic\ContaoSchoolTest\Task\TaskPresenter;
use Markocupic\ContaoSchoolTest\TestType\FigureAreaTestType;
use Markocupic\ContaoSchoolTest\TestType\TestTypeRegistry;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Session\Session;
use Symfony\Component\HttpFoundation\Session\Storage\MockArraySessionStorage;

class PreviewSessionTest extends TestCase
{
    public function testAttemptLivesInTheSessionOnly(): void
    {
        $preview = $this->preview();
        $session = new Session(new MockArraySessionStorage());
        $test = $this->record();

        $this->assertSame(['state' => 'none'], $preview->continue($session, $test));
        $this->assertNull($preview->row($session, $test));

        $run = $preview->start($session, $test, 'fr');
        $this->assertSame('running', $run['state']);
        $this->assertSame(PreviewSession::STUDENT, $run['student']);
        $this->assertFalse($run['lockOnLeave']);
        $this->assertSame('fr', $run['lang']);
        $this->assertEqualsWithDelta(20 * 60, $run['remaining'], 1);
        $this->assertCount(2, $run['sections']);

        // The solutions never reach the browser
        $json = json_encode($run, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $this->assertStringNotContainsString('"v"', $json);

        // Start again or reload: the same tasks (now in German)
        $tasks = $preview->row($session, $test)['tasks'];
        $again = $preview->start($session, $test, 'de');
        $this->assertSame($tasks, $preview->row($session, $test)['tasks']);
        $this->assertSame('de', $again['lang']);
        $this->assertSame('running', $preview->continue($session, $test)['state']);
        $this->assertSame('saved', $preview->save($session, $test, [])['state']);

        $done = $preview->submit($session, $test, []);
        $this->assertSame('finished', $done['state']);
        $this->assertSame(0, $done['points']);
        $this->assertGreaterThan(0, $done['max']);
        $this->assertSame('1', $done['grade']);

        // Finished stays finished until restart
        $this->assertSame('finished', $preview->start($session, $test)['state']);
        $row = $preview->row($session, $test);
        $this->assertSame(ParticipationStatus::FINISHED, $row['status']);
        $this->assertSame(PreviewSession::STUDENT, $row['studentName']);
        $this->assertSame($done['max'], $row['maxPoints']);

        $this->assertSame('running', $preview->restart($session, $test)['state']);
        $this->assertSame(ParticipationStatus::RUNNING, $preview->row($session, $test)['status']);
    }

    public function testStoredTasksOfTheTestAreUsed(): void
    {
        $preview = $this->preview();
        $session = new Session(new MockArraySessionStorage());
        $tasks = (new FigureAreaTestType())->generate($this->record());
        $test = [...$this->record(), 'tasks' => json_encode($tasks, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE)];

        $preview->start($session, $test);
        $this->assertSame($test['tasks'], $preview->row($session, $test)['tasks']);
    }

    public function testTimeUpHandsIn(): void
    {
        $preview = $this->preview();
        $session = new Session(new MockArraySessionStorage());
        $test = $this->record();
        $preview->start($session, $test);

        $key = 'markocupic_school_test_preview_7';
        $state = $session->get($key);
        $state['startedAt'] -= 21 * 60;
        $session->set($key, $state);

        $res = $preview->continue($session, $test);
        $this->assertSame('finished', $res['state']);
        $this->assertTrue($res['timeUp']);
        $this->assertSame(20 * 60, $preview->row($session, $test)['usedSeconds']);
    }

    public function testChangedTestStartsAnewAttempt(): void
    {
        $preview = $this->preview();
        $session = new Session(new MockArraySessionStorage());
        $test = $this->record();

        $this->assertCount(2, $preview->start($session, $test)['sections']);
        $this->assertSame('finished', $preview->submit($session, $test, [])['state']);

        // Teacher changes the tasks per section: the old attempt (even a finished one) is gone
        $changed = [...$test, 'taskCounts' => serialize([['kind' => 'kreis', 'count' => '3', 'difficulty' => 'hard']])];
        $this->assertSame(['state' => 'none'], $preview->continue($session, $changed));
        $run = $preview->start($session, $changed);
        $this->assertSame('running', $run['state']);
        $this->assertCount(1, $run['sections']);
        $this->assertCount(3, $run['sections'][0]['tasks']);

        // Another time limit is a change as well
        $this->assertSame(['state' => 'none'], $preview->continue($session, [...$changed, 'timeLimit' => 30]));
    }

    public function testReplaceOneTask(): void
    {
        $preview = $this->preview();
        $session = new Session(new MockArraySessionStorage());
        $test = [...$this->record(), 'taskCounts' => serialize([['kind' => 'rechteck', 'count' => '2', 'difficulty' => 'easy'], ['kind' => 'kreis', 'count' => '3', 'difficulty' => 'hard']])];
        $sections = (new FigureAreaTestType())->generate($test);
        $test['tasks'] = json_encode($sections, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        $preview->start($session, $test);
        $preview->save($session, $test, ['s0t0' => ['1', '2'], 's1t1' => ['5']]);

        // Same kind and difficulty, different from the other tasks of the section
        for ($i = 0; $i < 20; ++$i) {
            $task = $preview->newTask($test, $sections, 1);
            $this->assertSame('kreis', $task['area']);
            $this->assertNotContains($task['key'], array_column($sections[1]['tasks'], 'key'));
        }

        $this->assertNull($preview->newTask($test, $sections, 5), 'no such section');
        $this->assertNull($preview->newTask([...$test, 'taskCounts' => serialize([['kind' => 'trapez', 'count' => '1']])], $sections, 0), 'tasks no longer fit the rows');

        $sections[1]['tasks'][1] = $task;
        $test['tasks'] = json_encode($sections, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        $run = $preview->adopt($session, $test, ['s0t0' => ['1', '2'], 's1t1' => ['5']], 's1t1');

        $this->assertSame('running', $run['state']);
        $this->assertSame(['s0t0' => ['1', '2']], (array) $run['answers'], 'answers of the replaced task are gone, the others stay');
        $this->assertSame($test['tasks'], $preview->row($session, $test)['tasks']);
        $this->assertSame('running', $preview->continue($session, $test)['state'], 'the attempt fits the changed test');
    }

    public function testEveryTypeCanReplaceEverySection(): void
    {
        $types = [new \Markocupic\ContaoSchoolTest\TestType\AngleTestType(), new \Markocupic\ContaoSchoolTest\TestType\BinomialTestType(), new \Markocupic\ContaoSchoolTest\TestType\EquationTestType(), new FigureAreaTestType(), new \Markocupic\ContaoSchoolTest\TestType\GeometryTransformTestType(), new \Markocupic\ContaoSchoolTest\TestType\MentalArithmeticTestType(), new \Markocupic\ContaoSchoolTest\TestType\TriangleTestType()];
        $preview = new PreviewSession(new TestTypeRegistry($types), new TaskPresenter(), new Evaluator(new AnswerChecker()), new GradeCalculator());

        foreach ($types as $type) {
            $test = ['id' => 1, 'type' => $type->getAlias(), 'taskCounts' => ''];
            $sections = $type->generate($test);

            foreach (array_keys($sections) as $si) {
                $task = $preview->newTask($test, $sections, $si);
                $this->assertNotNull($task, $type->getAlias().' section '.$si);
                $this->assertSame($sections[$si]['tasks'][0]['a']['type'], $task['a']['type']);
            }
        }
    }

    public function testDifferentTestsDoNotMix(): void
    {
        $preview = $this->preview();
        $session = new Session(new MockArraySessionStorage());
        $preview->start($session, $this->record());

        $this->assertSame(['state' => 'none'], $preview->continue($session, [...$this->record(), 'id' => 8]));
    }

    private function preview(): PreviewSession
    {
        return new PreviewSession(new TestTypeRegistry([new FigureAreaTestType()]), new TaskPresenter(), new Evaluator(new AnswerChecker()), new GradeCalculator());
    }

    private function record(): array
    {
        return [
            'id' => 7,
            'title' => 'Flächen 2a',
            'type' => FigureAreaTestType::ALIAS,
            'tasks' => '',
            'timeLimit' => 20,
            'pointsForSix' => 0,
            'gradeStep' => '0.5',
            'difficulty' => 'easy',
            'taskCounts' => serialize([['kind' => 'rechteck', 'count' => '2'], ['kind' => 'dreieck', 'count' => '2']]),
        ];
    }
}
