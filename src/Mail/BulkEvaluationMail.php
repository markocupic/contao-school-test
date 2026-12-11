<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Mail;

use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Markocupic\ContaoSchoolTest\Participation\ParticipationStatus;

/**
 * «Auswertung an alle senden»: who gets a mail, who is skipped and why, the report and the
 * lock against a second run of the same test at the same time. The mails themselves are sent
 * in the background (Messenger\SendEvaluationMailsHandler) with EvaluationMailer, one by one.
 *
 * Mode "unsent": everybody who has not received an evaluation yet. Mode "all": everybody again
 * with a new link (the old one no longer works).
 */
class BulkEvaluationMail
{
    public const MODE_UNSENT = 'unsent';

    public const MODE_ALL = 'all';

    public const MODES = [self::MODE_UNSENT, self::MODE_ALL];

    /**
     * Type of the Contao job (tl_job.type).
     */
    public const JOB_TYPE = 'school_test_evaluation_mail';

    /**
     * A run whose job did not change for so long is considered stuck: a new run may start.
     */
    public const STALE_AFTER = 1800;

    public const SENT = 'sent';

    public const SKIPPED = 'skipped';

    public const FAILED = 'failed';

    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * Who would get a mail now.
     *
     * @param int $startedAt mode "all": mails sent since then belong to this run (not again)
     *
     * @return array{send: array<int, string>, skipped: list<array{0: string, 1: string}>} send:
     *                                                                                      participation ID => name; skipped: [name, reason]
     */
    public function recipients(int $testId, string $mode, int $startedAt = PHP_INT_MAX): array
    {
        $rows = $this->connection->fetchAllAssociative(
            'SELECT p.id, p.studentName, p.status, p.mailSentAt, s.email FROM tl_st_participation p LEFT JOIN tl_st_student s ON s.id = p.student WHERE p.pid = ? ORDER BY p.studentName, p.id',
            [$testId],
        );
        $send = [];
        $skipped = [];

        foreach ($rows as $row) {
            $name = self::plain($row['studentName']);
            $reason = $this->reason($row, $mode, $startedAt);

            if (null === $reason) {
                $send[(int) $row['id']] = $name;
            } else {
                $skipped[] = [$name, $reason];
            }
        }

        return ['send' => $send, 'skipped' => $skipped];
    }

    /**
     * Still to be sent right now? Checked again before every mail, so a message processed twice
     * (or a second run) never sends twice.
     */
    public function isDue(int $participationId, string $mode, int $startedAt): bool
    {
        $row = $this->connection->fetchAssociative(
            'SELECT p.id, p.status, p.mailSentAt, s.email FROM tl_st_participation p LEFT JOIN tl_st_student s ON s.id = p.student WHERE p.id = ?',
            [$participationId],
        );

        return $row && null === $this->reason($row, $mode, $startedAt);
    }

    /**
     * UUID of the job of a run that is still going on for this test, otherwise null.
     */
    public function runningJob(int $testId, int|null $now = null): string|null
    {
        $uuid = (string) $this->connection->fetchOne('SELECT evaluationMailJob FROM tl_st_test WHERE id = ?', [$testId]);

        if ('' === $uuid) {
            return null;
        }

        $job = $this->connection->fetchAssociative('SELECT status, tstamp FROM tl_job WHERE uuid = ?', [$uuid]);

        if (!$job || !\in_array($job['status'], ['new', 'pending'], true) || (int) $job['tstamp'] < ($now ?? time()) - self::STALE_AFTER) {
            return null;
        }

        return $uuid;
    }

    public function lock(int $testId, string $uuid): void
    {
        $this->connection->update('tl_st_test', ['evaluationMailJob' => $uuid], ['id' => $testId]);
    }

    /**
     * Only the run that holds the lock releases it.
     */
    public function unlock(int $testId, string $uuid): void
    {
        $this->connection->executeStatement("UPDATE tl_st_test SET evaluationMailJob = '' WHERE id = ? AND evaluationMailJob = ?", [$testId, $uuid]);
    }

    public function name(int $participationId): string
    {
        return self::plain($this->connection->fetchOne('SELECT studentName FROM tl_st_participation WHERE id = ?', [$participationId]));
    }

    /**
     * Report of a run as plain text (attachment of the job).
     *
     * @param list<array{0: string, 1: string, 2: string}> $log [name, sent|skipped|failed, address or reason]
     */
    public static function report(string $title, string $mode, int $startedAt, array $log): string
    {
        $groups = [self::SENT => [], self::FAILED => [], self::SKIPPED => []];

        foreach ($log as [$name, $state, $detail]) {
            $groups[$state][] = '- '.$name.('' !== $detail ? ': '.$detail : '');
        }

        $lines = [
            'Auswertung per E-Mail: '.$title,
            'Gestartet: '.date('d.m.Y H:i', $startedAt).' · '.(self::MODE_ALL === $mode ? 'an alle nochmals (neuer Link)' : 'nur an alle ohne Auswertung'),
            \sprintf('Gesendet: %d · Fehler: %d · Übersprungen: %d', \count($groups[self::SENT]), \count($groups[self::FAILED]), \count($groups[self::SKIPPED])),
        ];

        foreach ([self::SENT => 'Gesendet', self::FAILED => 'Fehler', self::SKIPPED => 'Übersprungen'] as $state => $heading) {
            if ($groups[$state]) {
                $lines[] = '';
                $lines[] = $heading;
                array_push($lines, ...$groups[$state]);
            }
        }

        return implode("\n", $lines)."\n";
    }

    /**
     * Log entries of the participations skipped from the start («s0», «s1» …).
     *
     * @param list<array{0: string, 1: string}> $skipped
     *
     * @return array<string, array{0: string, 1: string, 2: string}>
     */
    public static function skippedLog(array $skipped): array
    {
        $log = [];

        foreach ($skipped as $n => [$name, $reason]) {
            $log['s'.$n] = [$name, self::SKIPPED, $reason];
        }

        return $log;
    }

    public static function plain(mixed $value): string
    {
        return trim(StringUtil::decodeEntities((string) $value));
    }

    /**
     * Why there is no mail for this participation (null: a mail is due).
     */
    private function reason(array $row, string $mode, int $startedAt): string|null
    {
        $email = self::plain($row['email'] ?? '');

        return match (true) {
            ParticipationStatus::FINISHED !== $row['status'] => 'Test noch nicht abgegeben',
            '' === $email => 'keine E-Mail-Adresse',
            false === filter_var($email, FILTER_VALIDATE_EMAIL) => \sprintf('ungültige E-Mail-Adresse «%s»', $email),
            self::MODE_ALL !== $mode && (int) $row['mailSentAt'] > 0 => 'Auswertung bereits am '.date('d.m.Y', (int) $row['mailSentAt']).' gesendet',
            self::MODE_ALL === $mode && (int) $row['mailSentAt'] >= $startedAt => 'in diesem Versand bereits gesendet',
            default => null,
        };
    }
}
