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
 * A published test is withdrawn automatically some time after it was published, so that no
 * test stays open by mistake. The time of publishing (publishedAt) is set by TestDcaListener.
 *
 * The minutes come from config/config.yaml (0 = never):
 *
 *     markocupic_contao_school_test:
 *         unpublish_after: 120
 */
#[AsCronJob('minutely')]
class UnpublishTestsCron
{
    public function __construct(
        private readonly Connection $connection,
        #[Autowire(param: 'markocupic_contao_school_test.unpublish_after')]
        private readonly int $minutes = 120,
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
        if ($this->minutes <= 0) {
            return 0;
        }

        // Published without a time (before this feature, or not through the backend): the time starts now
        $this->connection->executeStatement('UPDATE tl_st_test SET publishedAt = ? WHERE published = 1 AND publishedAt = 0', [$now]);

        $tests = $this->connection->fetchAllKeyValue(
            'SELECT id, title FROM tl_st_test WHERE published = 1 AND publishedAt <= ?',
            [$now - $this->minutes * 60],
        );

        foreach ($tests as $id => $title) {
            // tstamp stays: the order of the test list does not change
            $this->connection->executeStatement('UPDATE tl_st_test SET published = 0, publishedAt = 0 WHERE id = ?', [(int) $id]);
            $this->logger?->info(\sprintf('Schultest «%s» (ID %d) nach %d Minuten automatisch zurückgezogen.', html_entity_decode((string) $title, ENT_QUOTES | ENT_HTML5), $id, $this->minutes));
        }

        return \count($tests);
    }
}
