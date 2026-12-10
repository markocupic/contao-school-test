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

namespace Markocupic\ContaoSchoolTest\EventListener\DataContainer;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCallback;
use Contao\DataContainer;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Markocupic\ContaoSchoolTest\Participation\Username;
use Markocupic\ContaoSchoolTest\Participation\UsernameGenerator;

class StudentDcaListener
{
    public function __construct(
        private readonly Connection $connection,
        private readonly UsernameGenerator $usernames,
    ) {
    }

    #[AsCallback(table: 'tl_st_student', target: 'list.sorting.child_record')]
    public function childRecord(array $row): string
    {
        $username = '' !== (string) ($row['username'] ?? '') ? ' <span class="label-info">['.StringUtil::specialchars($row['username']).']</span>' : '';

        $email = '' !== (string) ($row['email'] ?? '') ? ' <span style="color:#777">· '.StringUtil::specialchars($row['email']).'</span>' : '';

        return '<div>'.StringUtil::specialchars(trim($row['lastname'].' '.$row['firstname'])).$username.$email.'</div>';
    }

    /**
     * Normalized («Anna.Müller» → «anna.mueller») and unique within the class.
     */
    #[AsCallback(table: 'tl_st_student', target: 'fields.username.save')]
    public function saveUsername(mixed $value, DataContainer $dc): string
    {
        $username = Username::normalize((string) $value);

        if ('' === $username) {
            return '';
        }

        $classId = (int) ($dc->getCurrentRecord()['pid'] ?? 0);

        if ($this->usernames->isTaken($classId, $username, (int) $dc->id)) {
            throw new \RuntimeException(\sprintf('Den Benutzernamen «%s» hat in dieser Klasse schon jemand. Vorschlag: «%s».', $username, $this->usernames->unique($classId, $username, (int) $dc->id)));
        }

        return $username;
    }

    /**
     * Empty username: generated from first and last name.
     */
    #[AsCallback(table: 'tl_st_student', target: 'config.onsubmit')]
    public function onSubmit(DataContainer $dc): void
    {
        if (!$dc->id) {
            return;
        }

        $row = $this->connection->fetchAssociative('SELECT pid, firstname, lastname, username FROM tl_st_student WHERE id = ?', [(int) $dc->id]);

        if ($row && '' === (string) $row['username']) {
            $username = $this->usernames->unique((int) $row['pid'], Username::fromName((string) $row['firstname'], (string) $row['lastname']), (int) $dc->id);
            $this->connection->update('tl_st_student', ['username' => $username], ['id' => (int) $dc->id]);
        }
    }

    /**
     * A copied student gets a username of its own.
     */
    #[AsCallback(table: 'tl_st_student', target: 'config.oncopy')]
    public function onCopy(int|string $insertId): void
    {
        $this->connection->update('tl_st_student', ['username' => ''], ['id' => (int) $insertId]);
        $row = $this->connection->fetchAssociative('SELECT pid FROM tl_st_student WHERE id = ?', [(int) $insertId]);

        if ($row) {
            $this->usernames->ensureClass((int) $row['pid']);
        }
    }
}
