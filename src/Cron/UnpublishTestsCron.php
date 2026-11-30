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

namespace Markocupic\ContaoSchoolTest\Cron;

use Contao\CoreBundle\DependencyInjection\Attribute\AsCronJob;
use Doctrine\DBAL\Connection;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * A published test is withdrawn automatically 120 minutes after it was published, so that no
 * test stays open by mistake. The time of publishing (publishedAt) is set by TestDcaListener.
 */
#[AsCronJob('minutely')]
class UnpublishTestsCron
{
    public const MINUTES = 120;

    public function __construct(
        private readonly Connection $connection,
        #[Autowire(service: 'monolog.logger.contao.cron')]
        private readonly LoggerInterface|null $logger = null,
    ) {
    }

    public function __invoke(): void
    {
        $this->run(time());
    }

    /**
     * @return int number of tests that were unpublished
     */
    public function run(int $now): int
    {
        // Published without a time (before this feature, or not through the backend): the 120 minutes start now
        $this->connection->executeStatement('UPDATE tl_st_test SET publishedAt = ? WHERE published = 1 AND publishedAt = 0', [$now]);

        $tests = $this->connection->fetchAllKeyValue(
            'SELECT id, title FROM tl_st_test WHERE published = 1 AND publishedAt <= ?',
            [$now - self::MINUTES * 60],
        );

        foreach ($tests as $id => $title) {
            // tstamp stays: the order of the test list does not change
            $this->connection->executeStatement('UPDATE tl_st_test SET published = 0, publishedAt = 0 WHERE id = ?', [(int) $id]);
            $this->logger?->info(\sprintf('Schultest «%s» (ID %d) nach %d Minuten automatisch zurückgezogen.', html_entity_decode((string) $title, ENT_QUOTES | ENT_HTML5), $id, self::MINUTES));
        }

        return \count($tests);
    }
}
