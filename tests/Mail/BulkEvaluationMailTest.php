<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Tests\Mail;

use Contao\CoreBundle\Job\Job;
use Contao\CoreBundle\Job\Jobs;
use Contao\CoreBundle\Job\Owner;
use Contao\CoreBundle\Messenger\Message\JobIdAwareMessageInterface;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\DriverManager;
use Markocupic\ContaoSchoolTest\Mail\BulkEvaluationMail;
use Markocupic\ContaoSchoolTest\Mail\EvaluationMailer;
use Markocupic\ContaoSchoolTest\Messenger\SendEvaluationMailsHandler;
use Markocupic\ContaoSchoolTest\Messenger\SendEvaluationMailsMessage;
use PHPUnit\Framework\TestCase;

class BulkEvaluationMailTest extends TestCase
{
    public function testWhoGetsAMail(): void
    {
        $c = $this->createDatabase(6);
        $c->update('tl_st_participation', ['status' => 'running'], ['id' => 2]);
        $c->update('tl_st_student', ['email' => ''], ['id' => 3]);
        $c->update('tl_st_student', ['email' => 'kein-mail'], ['id' => 4]);
        $c->update('tl_st_participation', ['mailSentAt' => 1_000], ['id' => 5]);
        $bulk = new BulkEvaluationMail($c);

        $unsent = $bulk->recipients(1, BulkEvaluationMail::MODE_UNSENT);
        $this->assertSame([1 => 'Kind 01', 6 => 'Kind 06'], $unsent['send']);
        $this->assertSame([
            ['Kind 02', 'Test noch nicht abgegeben'],
            ['Kind 03', 'keine E-Mail-Adresse'],
            ['Kind 04', 'ungültige E-Mail-Adresse «kein-mail»'],
            ['Kind 05', 'Auswertung bereits am '.date('d.m.Y', 1_000).' gesendet'],
        ], $unsent['skipped']);

        // Everybody again: also Kind 05, but not twice within the same run
        $this->assertSame([1, 5, 6], array_keys($bulk->recipients(1, BulkEvaluationMail::MODE_ALL)['send']));
        $this->assertTrue($bulk->isDue(5, BulkEvaluationMail::MODE_ALL, 2_000));
        $this->assertFalse($bulk->isDue(5, BulkEvaluationMail::MODE_ALL, 900));
        $this->assertFalse($bulk->isDue(5, BulkEvaluationMail::MODE_UNSENT, 2_000));
        $this->assertFalse($bulk->isDue(2, BulkEvaluationMail::MODE_ALL, 2_000));
        $this->assertFalse($bulk->isDue(99, BulkEvaluationMail::MODE_ALL, 2_000));
        $this->assertSame([], $bulk->recipients(2, BulkEvaluationMail::MODE_ALL)['send']);
    }

    public function testOnlyOneRunPerTestAtATime(): void
    {
        $c = $this->createDatabase(1);
        $bulk = new BulkEvaluationMail($c);
        $uuid = '6f1c3e1a-4b7d-4c2e-9a10-1234567890ab';
        $this->assertNull($bulk->runningJob(1));

        $bulk->lock(1, $uuid);
        $this->assertNull($bulk->runningJob(1), 'job row missing (deleted in the backend)');

        $c->insert('tl_job', ['uuid' => $uuid, 'status' => 'pending', 'tstamp' => 10_000]);
        $this->assertSame($uuid, $bulk->runningJob(1, 10_000 + 60));
        $this->assertNull($bulk->runningJob(1, 10_000 + BulkEvaluationMail::STALE_AFTER + 1), 'stuck run');

        $c->update('tl_job', ['status' => 'completed'], ['uuid' => $uuid]);
        $this->assertNull($bulk->runningJob(1, 10_000));

        // Only the run holding the lock releases it
        $bulk->unlock(1, 'aaaaaaaa-4b7d-4c2e-9a10-1234567890ab');
        $this->assertSame($uuid, $c->fetchOne('SELECT evaluationMailJob FROM tl_st_test WHERE id = 1'));
        $bulk->unlock(1, $uuid);
        $this->assertSame('', $c->fetchOne('SELECT evaluationMailJob FROM tl_st_test WHERE id = 1'));
    }

    public function testRunInBatchesWithReport(): void
    {
        $c = $this->createDatabase(25);
        $c->update('tl_st_participation', ['status' => 'open'], ['id' => 25]);
        $bulk = new BulkEvaluationMail($c);
        [$jobs, $mailer] = [$this->jobs(), $this->mailer($c, failFor: [7])];
        $handler = new SendEvaluationMailsHandler($jobs, $bulk, $mailer, 0);

        $message = $this->start($jobs, $bulk, 1, BulkEvaluationMail::MODE_UNSENT);
        $this->assertSame(24, $message->total);
        $handler($message);

        // First batch: 20 recipients (Kind 07 fails), the rest in a new message of the same job
        $this->assertCount(19, $mailer->sent);
        $this->assertCount(1, $jobs->dispatched);
        $next = $jobs->dispatched[0];
        $this->assertSame($message->getJobId(), $next->getJobId());
        $this->assertCount(4, $next->recipients);
        $job = $jobs->getByUuid($message->getJobId());
        $this->assertTrue($job->isPending());
        $this->assertEqualsWithDelta(20 / 24 * 100, $job->getProgress(), 0.01);

        // Processed twice (retry): nothing is sent twice, the log keeps one line per child
        $handler($message);
        $this->assertCount(19, $mailer->sent);
        $this->assertCount(21, $jobs->getByUuid($message->getJobId())->getMetadata()['log']);
        $this->assertEqualsWithDelta(20 / 24 * 100, $jobs->getByUuid($message->getJobId())->getProgress(), 0.01);
        $jobs->dispatched = [];

        $handler($next);
        $this->assertCount(23, $mailer->sent, '24 due, Kind 07 failed');
        $this->assertSame([], $jobs->dispatched);

        $job = $jobs->getByUuid($message->getJobId());
        $this->assertTrue($job->isCompleted());
        $this->assertSame(['Kind 07: Mailserver nicht erreichbar'], $job->getWarnings());
        $this->assertFalse($job->hasErrors());
        $this->assertSame('', $c->fetchOne('SELECT evaluationMailJob FROM tl_st_test WHERE id = 1'), 'lock released');

        $report = array_values($jobs->attachments)[0];
        $this->assertStringContainsString('Gesendet: 23 · Fehler: 1 · Übersprungen: 1', $report);
        $this->assertStringContainsString("Fehler\n- Kind 07: Mailserver nicht erreichbar", $report);
        $this->assertStringContainsString('- Kind 25: Test noch nicht abgegeben', $report);
        $this->assertStringContainsString('- Kind 01: kind01@example.org', $report);

        // Second run «nur an alle ohne Auswertung»: only Kind 07, whose mail failed
        $second = $this->start($jobs, $bulk, 1, BulkEvaluationMail::MODE_UNSENT);
        $this->assertSame([7 => 'Kind 07'], $second->recipients);

        // «An alle nochmals»: everybody who handed in, each once
        $mailer->failFor = [];
        $mailer->sent = [];
        $c->executeStatement('UPDATE tl_st_participation SET mailSentAt = mailSentAt - 60 WHERE mailSentAt > 0');
        $again = $this->start($jobs, $bulk, 1, BulkEvaluationMail::MODE_ALL);
        $handler($again);
        $handler($jobs->dispatched[array_key_last($jobs->dispatched)]);
        $handler($again);
        $this->assertCount(24, $mailer->sent);
        $this->assertCount(24, array_unique($mailer->sent));
    }

    public function testNotASingleMailMeansFailed(): void
    {
        $c = $this->createDatabase(2);
        $bulk = new BulkEvaluationMail($c);
        $jobs = $this->jobs();
        $handler = new SendEvaluationMailsHandler($jobs, $bulk, $this->mailer($c, failFor: [1, 2]), 0);
        $message = $this->start($jobs, $bulk, 1, BulkEvaluationMail::MODE_UNSENT);
        $handler($message);

        $job = $jobs->getByUuid($message->getJobId());
        $this->assertTrue($job->isCompleted());
        $this->assertTrue($job->hasErrors());
    }

    public function testDeletedJobStopsTheRun(): void
    {
        $c = $this->createDatabase(2);
        $bulk = new BulkEvaluationMail($c);
        $jobs = $this->jobs();
        $mailer = $this->mailer($c);
        $message = $this->start($jobs, $bulk, 1, BulkEvaluationMail::MODE_UNSENT);
        $jobs->jobs = [];

        (new SendEvaluationMailsHandler($jobs, $bulk, $mailer, 0))($message);
        $this->assertSame([], $mailer->sent);
        $this->assertSame('', $c->fetchOne('SELECT evaluationMailJob FROM tl_st_test WHERE id = 1'));
    }

    /**
     * What ParticipationController::startRun() does.
     */
    private function start(object $jobs, BulkEvaluationMail $bulk, int $testId, string $mode): SendEvaluationMailsMessage
    {
        $now = time();
        $recipients = $bulk->recipients($testId, $mode, $now);
        $job = Job::new(BulkEvaluationMail::JOB_TYPE, new Owner(1))->withMetadata([
            'title' => 'Zehnerpotenzen',
            'log' => BulkEvaluationMail::skippedLog($recipients['skipped']),
        ]);
        $jobs->persist($job);
        $bulk->lock($testId, $job->getUuid());
        $message = new SendEvaluationMailsMessage($testId, $mode, $now, $recipients['send'], \count($recipients['send']), 'https://schule.example.org');
        $message->setJobId($job->getUuid());

        return $message;
    }

    private function jobs(): object
    {
        return new class extends Jobs {
            /** @var array<string, Job> */
            public array $jobs = [];

            public array $dispatched = [];

            public array $attachments = [];

            public function __construct()
            {
            }

            public function getByUuid(string $uuid): Job|null
            {
                return $this->jobs[$uuid] ?? null;
            }

            public function persist(Job $job, bool $applyRecursive = true): void
            {
                $this->jobs[$job->getUuid()] = $job;
            }

            public function dispatchJob(JobIdAwareMessageInterface $message, Job $job): void
            {
                $message->setJobId($job->getUuid());
                $this->dispatched[] = $message;
            }

            public function addAttachment(Job $job, string $identifier, mixed $contents): void
            {
                $this->attachments[$job->getUuid().'/'.$identifier] = $contents;
            }
        };
    }

    /**
     * @param list<int> $failFor participation IDs whose mail fails
     */
    private function mailer(Connection $c, array $failFor = []): object
    {
        $mailer = new class extends EvaluationMailer {
            public Connection $c;

            public array $failFor = [];

            public array $sent = [];

            public function __construct()
            {
            }

            public function send(int $participationId, string $replyTo = '', string $teacher = ''): string
            {
                if (\in_array($participationId, $this->failFor, true)) {
                    throw new \RuntimeException('Mailserver nicht erreichbar');
                }

                $this->c->update('tl_st_participation', ['mailSentAt' => time()], ['id' => $participationId]);
                $this->sent[] = $participationId;

                return (string) $this->c->fetchOne('SELECT s.email FROM tl_st_student s JOIN tl_st_participation p ON p.student = s.id WHERE p.id = ?', [$participationId]);
            }
        };
        $mailer->c = $c;
        $mailer->failFor = $failFor;

        return $mailer;
    }

    private function createDatabase(int $students): Connection
    {
        $c = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $c->executeStatement("CREATE TABLE tl_st_test (id INTEGER PRIMARY KEY, title TEXT, evaluationMailJob TEXT DEFAULT '')");
        $c->executeStatement("CREATE TABLE tl_st_student (id INTEGER PRIMARY KEY, email TEXT DEFAULT '')");
        $c->executeStatement("CREATE TABLE tl_st_participation (id INTEGER PRIMARY KEY, pid INT, student INT, studentName TEXT, status TEXT, mailSentAt INT DEFAULT 0)");
        $c->executeStatement('CREATE TABLE tl_job (uuid TEXT, status TEXT, tstamp INT)');
        $c->insert('tl_st_test', ['id' => 1, 'title' => 'Zehnerpotenzen']);
        $c->insert('tl_st_test', ['id' => 2, 'title' => 'Leer']);

        for ($i = 1; $i <= $students; ++$i) {
            $c->insert('tl_st_student', ['id' => $i, 'email' => \sprintf('kind%02d@example.org', $i)]);
            $c->insert('tl_st_participation', ['id' => $i, 'pid' => 1, 'student' => $i, 'studentName' => \sprintf('Kind %02d', $i), 'status' => 'finished']);
        }

        return $c;
    }
}
