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

namespace Markocupic\ContaoSchoolTest\Mail;

use Doctrine\DBAL\Connection;
use Markocupic\ContaoSchoolTest\Participation\ParticipationStatus;

/**
 * Personal link to the evaluation sheet in the evaluation mail.
 *
 * The token is 32 random bytes (64 hex characters) and only stands in the mail; the database
 * keeps its SHA-256 (tl_st_participation.evaluationToken). Every mail gets a new token, the
 * one before stops working. The link ends after the configured number of days (counted from
 * tl_st_participation.mailSentAt) and when the participation is reset.
 */
class EvaluationLink
{
    public const TOKEN_PATTERN = '[a-f0-9]{64}';

    /**
     * @param int $lifetime days the link is valid, 0 = no limit
     */
    public function __construct(
        private readonly Connection $connection,
        private readonly int $lifetime,
    ) {
    }

    public static function hash(string $token): string
    {
        return hash('sha256', $token);
    }

    /**
     * New token for the participation; stored together with the time of the mail.
     */
    public function issue(int $participationId, int|null $now = null): string
    {
        $token = bin2hex(random_bytes(32));

        $this->connection->update('tl_st_participation', [
            'evaluationToken' => self::hash($token),
            'mailSentAt' => $now ?? time(),
        ], ['id' => $participationId]);

        return $token;
    }

    /**
     * Time the link of a mail sent at $sentAt ends, null = never.
     */
    public function validUntil(int $sentAt): int|null
    {
        return $this->lifetime > 0 ? $sentAt + $this->lifetime * 86400 : null;
    }

    /**
     * The finished participation of a valid token, otherwise null (unknown, expired, reset).
     */
    public function find(string $token, int|null $now = null): array|null
    {
        if (1 !== preg_match('/^'.self::TOKEN_PATTERN.'$/', $token)) {
            return null;
        }

        $row = $this->connection->fetchAssociative('SELECT * FROM tl_st_participation WHERE evaluationToken = ?', [self::hash($token)]);

        if (!$row || ParticipationStatus::FINISHED !== $row['status']) {
            return null;
        }

        $until = $this->validUntil((int) $row['mailSentAt']);

        return null !== $until && ($now ?? time()) > $until ? null : $row;
    }
}
