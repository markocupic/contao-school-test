<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Migration;

use Contao\CoreBundle\Migration\AbstractMigration;
use Contao\CoreBundle\Migration\MigrationResult;
use Doctrine\DBAL\Connection;
use Markocupic\ContaoSchoolTest\Participation\UsernameGenerator;

/**
 * Students recorded before the username login get their username («vorname.nachname»).
 * contao:migrate runs this again after the database update has added the column.
 */
class StudentUsernameMigration extends AbstractMigration
{
    public function __construct(
        private readonly Connection $connection,
        private readonly UsernameGenerator $usernames,
    ) {
    }

    public function shouldRun(): bool
    {
        $schema = $this->connection->createSchemaManager();

        if (!$schema->tablesExist(['tl_st_student']) || !isset($schema->listTableColumns('tl_st_student')['username'])) {
            return false;
        }

        return (bool) $this->connection->fetchOne("SELECT COUNT(*) FROM tl_st_student WHERE username IS NULL OR username = ''");
    }

    public function run(): MigrationResult
    {
        $classes = $this->connection->fetchFirstColumn("SELECT DISTINCT pid FROM tl_st_student WHERE username IS NULL OR username = ''");

        foreach ($classes as $classId) {
            $this->usernames->ensureClass((int) $classId);
        }

        return $this->createResult(true, 'Usernames for the test login generated.');
    }
}
