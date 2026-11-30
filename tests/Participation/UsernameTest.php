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
use Markocupic\ContaoSchoolTest\Participation\Username;
use Markocupic\ContaoSchoolTest\Participation\UsernameGenerator;
use PHPUnit\Framework\TestCase;

class UsernameTest extends TestCase
{
    public function testFromName(): void
    {
        $this->assertSame('anna.muster', Username::fromName('Anna', 'Muster'));
        $this->assertSame('lea.muellermeier', Username::fromName('Léa', 'Müller-Meier'));
        $this->assertSame('annalena.vonarx', Username::fromName('Anna Lena', 'von Arx'));
        $this->assertSame('francois.desaintexupery', Username::fromName('François', 'de Saint-Exupéry'));
        $this->assertSame('juergen.oezdemir', Username::fromName('J&uuml;rgen', 'Özdemir'), 'Contao input encoding');
        $this->assertSame('dragan.petrovic', Username::fromName('Dragan', 'Petrović'));
        $this->assertSame('ines', Username::fromName('Inès', ''));
        $this->assertSame('schueler', Username::fromName('李', '王'));
    }

    public function testNormalizeTheInput(): void
    {
        $this->assertSame('lea.muellermeier', Username::normalize('  Léa.Müller-Meier '));
        $this->assertSame('lea.muellermeier', Username::normalize('LEA.MUELLERMEIER'));
        $this->assertSame('anna.muster2', Username::normalize('anna..muster2.'));
        $this->assertSame('', Username::normalize(' - '));
    }

    public function testUniqueWithinTheClass(): void
    {
        $c = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $c->executeStatement("CREATE TABLE tl_st_student (id INTEGER PRIMARY KEY, pid INT, firstname TEXT, lastname TEXT, username TEXT DEFAULT '')");

        foreach ([[1, 'Anna', 'Muster', ''], [1, 'Anna', 'Muster', ''], [1, 'Änna', 'Muster', ''], [1, 'Ben', 'Hofer', 'ben'], [2, 'Anna', 'Muster', '']] as [$pid, $first, $last, $user]) {
            $c->insert('tl_st_student', ['pid' => $pid, 'firstname' => $first, 'lastname' => $last, 'username' => $user]);
        }

        $generator = new UsernameGenerator($c);
        $generator->ensureClass(1);
        $generator->ensureClass(2);

        $this->assertSame(['anna.muster', 'anna.muster2', 'aenna.muster', 'ben', 'anna.muster'], $c->fetchFirstColumn('SELECT username FROM tl_st_student ORDER BY id'));
        $this->assertTrue($generator->isTaken(1, 'ben', 1));
        $this->assertFalse($generator->isTaken(1, 'ben', 4), 'the own username is not taken');
        $this->assertSame('anna.muster3', $generator->unique(1, 'anna.muster', 99));
    }
}
