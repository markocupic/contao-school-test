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
 * Gives every student of a class a username (tl_st_student.username), unique within the class:
 * «anna.muster», for a second Anna Muster «anna.muster2».
 */
class UsernameGenerator
{
    public function __construct(private readonly Connection $connection)
    {
    }

    /**
     * Students of the class without a username get one.
     */
    public function ensureClass(int $classId): void
    {
        $students = $this->connection->fetchAllAssociative("SELECT id, firstname, lastname FROM tl_st_student WHERE pid = ? AND (username IS NULL OR username = '') ORDER BY lastname, firstname, id", [$classId]);

        foreach ($students as $student) {
            $username = $this->unique($classId, Username::fromName((string) $student['firstname'], (string) $student['lastname']), (int) $student['id']);
            $this->connection->update('tl_st_student', ['username' => $username], ['id' => $student['id']]);
        }
    }

    /**
     * $base, or $base with a number, not used by another student of the class.
     */
    public function unique(int $classId, string $base, int $studentId): string
    {
        $taken = array_flip(array_map('strval', $this->connection->fetchFirstColumn('SELECT username FROM tl_st_student WHERE pid = ? AND id != ?', [$classId, $studentId])));
        $username = $base;

        for ($i = 2; isset($taken[$username]); ++$i) {
            $username = $base.$i;
        }

        return $username;
    }

    public function isTaken(int $classId, string $username, int $studentId): bool
    {
        return (bool) $this->connection->fetchOne('SELECT COUNT(*) FROM tl_st_student WHERE pid = ? AND id != ? AND username = ?', [$classId, $studentId, $username]);
    }
}
