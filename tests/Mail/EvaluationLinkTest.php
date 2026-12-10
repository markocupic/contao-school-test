<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Tests\Mail;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Markocupic\ContaoSchoolTest\Mail\EvaluationLink;
use Markocupic\ContaoSchoolTest\Participation\ParticipationReset;
use Markocupic\ContaoSchoolTest\Participation\ParticipationStatus;
use PHPUnit\Framework\TestCase;

class EvaluationLinkTest extends TestCase
{
    private const DAY = 86400;

    public function testTokenIsRandomAndOnlyItsHashIsStored(): void
    {
        $c = $this->connection();
        $link = new EvaluationLink($c, 30);

        $token = $link->issue(7, 1000);

        $this->assertMatchesRegularExpression('/^'.EvaluationLink::TOKEN_PATTERN.'$/', $token);
        $this->assertNotSame($token, $link->issue(8, 1000));

        $row = $c->fetchAssociative('SELECT * FROM tl_st_participation WHERE id = 7');
        $this->assertSame(hash('sha256', $token), $row['evaluationToken']);
        $this->assertNotSame($token, $row['evaluationToken']);
        $this->assertSame(1000, (int) $row['mailSentAt']);
    }

    public function testFindsOnlyTheParticipationOfTheToken(): void
    {
        $c = $this->connection();
        $link = new EvaluationLink($c, 30);

        $anna = $link->issue(7, 1000);
        $ben = $link->issue(8, 1000);

        $this->assertSame(7, (int) $link->find($anna, 1000)['id']);
        $this->assertSame(8, (int) $link->find($ben, 1000)['id']);

        $this->assertNull($link->find(str_repeat('a', 64), 1000), 'unknown token');
        $this->assertNull($link->find('', 1000));
        $this->assertNull($link->find(substr($anna, 0, 63), 1000), 'too short');
        $this->assertNull($link->find(strtoupper($anna), 1000), 'exactly as issued');
        $this->assertNull($link->find(hash('sha256', $anna), 1000), 'the stored hash is not a token');
        $this->assertNull($link->find("' OR 1=1 --", 1000));
    }

    public function testParticipationsWithoutAMailHaveNoLink(): void
    {
        $link = new EvaluationLink($this->connection(), 30);

        // evaluationToken is empty for all three: the hash of nothing must not match
        $this->assertNull($link->find('', 1000));
        $this->assertNull($link->find(hash('sha256', ''), 1000));
    }

    public function testNewMailReplacesTheOldLink(): void
    {
        $link = new EvaluationLink($this->connection(), 30);

        $first = $link->issue(7, 1000);
        $second = $link->issue(7, 2000);

        $this->assertNull($link->find($first, 2000));
        $this->assertSame(7, (int) $link->find($second, 2000)['id']);
    }

    public function testLinkExpires(): void
    {
        $link = new EvaluationLink($this->connection(), 30);
        $token = $link->issue(7, 1000);

        $this->assertSame(1000 + 30 * self::DAY, $link->validUntil(1000));
        $this->assertNotNull($link->find($token, 1000 + 30 * self::DAY));
        $this->assertNull($link->find($token, 1000 + 30 * self::DAY + 1));
    }

    public function testNoLimit(): void
    {
        $link = new EvaluationLink($this->connection(), 0);
        $token = $link->issue(7, 1000);

        $this->assertNull($link->validUntil(1000));
        $this->assertNotNull($link->find($token, 1000 + 5000 * self::DAY));
    }

    public function testOnlyFinishedTests(): void
    {
        $c = $this->connection();
        $link = new EvaluationLink($c, 30);
        $token = $link->issue(9, 1000);

        $this->assertNull($link->find($token, 1000), 'participation 9 is locked');
    }

    public function testResetEndsTheLink(): void
    {
        $c = $this->connection();
        $link = new EvaluationLink($c, 30);
        $token = $link->issue(7, 1000);

        (new ParticipationReset($c))->reset(7);

        $this->assertNull($link->find($token, 1000));
        $this->assertSame('', $c->fetchOne('SELECT evaluationToken FROM tl_st_participation WHERE id = 7'));
    }

    private function connection(): Connection
    {
        $c = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $c->executeStatement("CREATE TABLE tl_st_participation (id INTEGER PRIMARY KEY, pid INT, tstamp INT DEFAULT 0, student INT, studentName TEXT DEFAULT '', code TEXT UNIQUE, status TEXT DEFAULT 'open', token TEXT DEFAULT '', tasks TEXT, answers TEXT, points INT DEFAULT 0, maxPoints INT DEFAULT 0, grade TEXT DEFAULT '', lockCount INT DEFAULT 0, runningSince INT DEFAULT 0, usedSeconds INT DEFAULT 0, lang TEXT DEFAULT 'de', startedAt INT DEFAULT 0, finishedAt INT DEFAULT 0, mailSentAt INT DEFAULT 0, evaluationToken TEXT DEFAULT '', log TEXT)");

        foreach ([[7, 'Muster Anna', '11111', ParticipationStatus::FINISHED], [8, 'Beispiel Ben', '22222', ParticipationStatus::FINISHED], [9, 'Probe Cleo', '33333', ParticipationStatus::LOCKED]] as [$id, $name, $code, $status]) {
            $c->insert('tl_st_participation', ['id' => $id, 'pid' => 1, 'student' => $id, 'studentName' => $name, 'code' => $code, 'status' => $status, 'log' => '[]']);
        }

        return $c;
    }
}
