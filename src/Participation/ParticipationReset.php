<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Participation;

use Doctrine\DBAL\Connection;

/**
 * Sets a participation back to «open»: the student starts again from the beginning with the same
 * username and code. Answers, points, grade, time, lock counter, the «evaluation sent» mark and the link of the evaluation mail are gone; the tasks too, so
 * without «Gleiche Aufgaben für alle» there are new ones. The log keeps a «reset» entry.
 */
class ParticipationReset
{
    public function __construct(private readonly Connection $connection)
    {
    }

    public function reset(int $id): void
    {
        $log = $this->connection->fetchOne('SELECT log FROM tl_st_participation WHERE id = ?', [$id]);

        if (false === $log) {
            return;
        }

        $entries = json_decode((string) $log, true);
        $entries = \is_array($entries) ? $entries : [];
        $entries[] = ['t' => time(), 'e' => 'reset'];

        $this->connection->update('tl_st_participation', [
            'status' => ParticipationStatus::OPEN,
            'token' => '',
            'tasks' => null,
            'answers' => null,
            'points' => 0,
            'maxPoints' => 0,
            'grade' => '',
            'lang' => 'de',
            'lockCount' => 0,
            'startedAt' => 0,
            'finishedAt' => 0,
            'runningSince' => 0,
            'usedSeconds' => 0,
            'mailSentAt' => 0,
            'evaluationToken' => '',
            'tstamp' => time(),
            'log' => json_encode(\array_slice($entries, -200), JSON_THROW_ON_ERROR),
        ], ['id' => $id]);
    }
}
