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

namespace Markocupic\ContaoSchoolTest\Tests\Cron;

use Doctrine\DBAL\DriverManager;
use Markocupic\ContaoSchoolTest\Cron\UnpublishTestsCron;
use PHPUnit\Framework\TestCase;

class UnpublishTestsCronTest extends TestCase
{
    public function testUnpublishesAfter120Minutes(): void
    {
        $c = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $c->executeStatement('CREATE TABLE tl_st_test (id INTEGER PRIMARY KEY, title TEXT, published INT DEFAULT 0, publishedAt INT DEFAULT 0)');

        $now = 1_800_000_000;
        $c->insert('tl_st_test', ['id' => 1, 'title' => 'Fresh', 'published' => 1, 'publishedAt' => $now - 119 * 60]);
        $c->insert('tl_st_test', ['id' => 2, 'title' => 'Due', 'published' => 1, 'publishedAt' => $now - 120 * 60]);
        $c->insert('tl_st_test', ['id' => 3, 'title' => 'Old', 'published' => 1, 'publishedAt' => $now - 5000 * 60]);
        $c->insert('tl_st_test', ['id' => 4, 'title' => 'Without time', 'published' => 1, 'publishedAt' => 0]);
        $c->insert('tl_st_test', ['id' => 5, 'title' => 'Not published', 'published' => 0, 'publishedAt' => 0]);

        $cron = new UnpublishTestsCron($c);
        $this->assertSame(2, $cron->run($now));

        $published = static fn (): array => array_map('intval', $c->fetchFirstColumn('SELECT id FROM tl_st_test WHERE published = 1 ORDER BY id'));
        $this->assertSame([1, 4], $published());

        // A published test without a time gets the full 120 minutes from the first run
        $this->assertSame($now, (int) $c->fetchOne('SELECT publishedAt FROM tl_st_test WHERE id = 4'));
        $this->assertSame(0, (int) $c->fetchOne('SELECT publishedAt FROM tl_st_test WHERE id = 2'));

        $this->assertSame(1, $cron->run($now + 60));
        $this->assertSame([4], $published());
        $this->assertSame(0, $cron->run($now + 119 * 60));
        $this->assertSame(1, $cron->run($now + 120 * 60));
        $this->assertSame([], $published());
    }

    public function testMinutesAreConfigurable(): void
    {
        $c = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true]);
        $c->executeStatement('CREATE TABLE tl_st_test (id INTEGER PRIMARY KEY, title TEXT, published INT DEFAULT 0, publishedAt INT DEFAULT 0)');

        $now = 1_800_000_000;
        $c->insert('tl_st_test', ['id' => 1, 'title' => 'Test', 'published' => 1, 'publishedAt' => $now - 45 * 60]);

        // 0: tests are never unpublished automatically
        $this->assertSame(0, (new UnpublishTestsCron($c, 0))->run($now + 100000 * 60));
        $this->assertSame(0, (new UnpublishTestsCron($c, 46))->run($now));
        $this->assertSame(1, (new UnpublishTestsCron($c, 45))->run($now));
    }
}
