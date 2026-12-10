<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Tests\Participation;

use Doctrine\DBAL\DriverManager;
use Markocupic\ContaoSchoolTest\Participation\ParticipationReset;
use Markocupic\ContaoSchoolTest\Participation\ParticipationStatus;
use PHPUnit\Framework\TestCase;

class ParticipationResetTest extends TestCase
{
    public function testResetToOpen(): void
    {
        $c = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $c->executeStatement("CREATE TABLE tl_st_participation (id INTEGER PRIMARY KEY, pid INT, tstamp INT DEFAULT 0, student INT, studentName TEXT DEFAULT '', code TEXT UNIQUE, status TEXT DEFAULT 'open', token TEXT DEFAULT '', tasks TEXT, answers TEXT, points INT DEFAULT 0, maxPoints INT DEFAULT 0, grade TEXT DEFAULT '', lockCount INT DEFAULT 0, runningSince INT DEFAULT 0, usedSeconds INT DEFAULT 0, lang TEXT DEFAULT 'de', startedAt INT DEFAULT 0, finishedAt INT DEFAULT 0, mailSentAt INT DEFAULT 0, evaluationToken TEXT DEFAULT '', log TEXT)");
        $c->insert('tl_st_participation', [
            'id' => 7, 'pid' => 1, 'student' => 3, 'studentName' => 'Muster Anna', 'code' => '12345', 'status' => ParticipationStatus::LOCKED,
            'token' => 'abc', 'tasks' => '[]', 'answers' => '{"s0t0":"5"}', 'points' => 4, 'maxPoints' => 10, 'grade' => '3', 'lockCount' => 2,
            'runningSince' => 100, 'usedSeconds' => 300, 'lang' => 'fr', 'startedAt' => 50, 'finishedAt' => 0, 'mailSentAt' => 900, 'evaluationToken' => 'abc123', 'log' => '[{"t":1,"e":"started:fr"}]',
        ]);

        (new ParticipationReset($c))->reset(7);
        $row = $c->fetchAssociative('SELECT * FROM tl_st_participation WHERE id = 7');

        $this->assertSame(ParticipationStatus::OPEN, $row['status']);
        $this->assertSame('12345', $row['code'], 'same code');
        $this->assertSame(0, (int) $row['mailSentAt'], 'evaluation can be sent again after the next attempt');
        $this->assertSame('', $row['evaluationToken'], 'the link in the mail no longer works');
        $this->assertSame('Muster Anna', $row['studentName']);
        $this->assertNull($row['tasks']);
        $this->assertNull($row['answers']);
        $this->assertSame('', $row['token']);
        $this->assertSame('', $row['grade']);
        $this->assertSame('de', $row['lang']);

        foreach (['points', 'maxPoints', 'lockCount', 'runningSince', 'usedSeconds', 'startedAt', 'finishedAt'] as $field) {
            $this->assertSame(0, (int) $row[$field], $field);
        }

        $this->assertSame(['started:fr', 'reset'], array_column(json_decode($row['log'], true), 'e'));

        // Unknown ID: nothing happens
        (new ParticipationReset($c))->reset(99);
        $this->assertSame(1, (int) $c->fetchOne('SELECT COUNT(*) FROM tl_st_participation'));
    }
}
