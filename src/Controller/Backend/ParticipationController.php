<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Controller\Backend;

use Contao\CoreBundle\Exception\AccessDeniedException;
use Contao\CoreBundle\Exception\RedirectResponseException;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\CoreBundle\Security\DataContainer\UpdateAction;
use Contao\DataContainer;
use Doctrine\DBAL\Connection;
use Markocupic\ContaoSchoolTest\Participation\ParticipationReset;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * «Zurücksetzen» in the participation list (key=reset, see contao/config/config.php): the student
 * can start the test again from the beginning.
 */
class ParticipationController
{
    public function __construct(
        private readonly Connection $connection,
        private readonly RequestStack $requestStack,
        private readonly Security $security,
        private readonly ParticipationReset $reset,
        private readonly UrlGeneratorInterface $router,
    ) {
    }

    public function reset(DataContainer|null $dc = null): string
    {
        $request = $this->requestStack->getCurrentRequest();
        $id = (int) $request?->query->get('id');
        $row = $this->connection->fetchAssociative('SELECT * FROM tl_st_participation WHERE id = ?', [$id]);

        if (!$request || !$row) {
            throw new \RuntimeException(\sprintf('Participation ID %d not found.', $id));
        }

        // Only clicks from the backend itself (a link on another site must not reset tests)
        if (!$this->isSameOrigin($request)) {
            throw new AccessDeniedException('Resetting is only possible from the backend.');
        }

        // Owner of the test or admin (Security\ParticipationVoter)
        if (!$this->security->isGranted(ContaoCorePermissions::DC_PREFIX.'tl_st_participation', new UpdateAction('tl_st_participation', $row, ['status' => 'open']))) {
            throw new AccessDeniedException(\sprintf('Not allowed to reset participation ID %d.', $id));
        }

        $this->reset->reset($id);

        throw new RedirectResponseException($this->router->generate('contao_backend', array_filter([
            'do' => 'st_tests',
            'table' => 'tl_st_participation',
            'id' => (int) $row['pid'],
            'ref' => $request->attributes->get('_contao_referer_id'),
        ])));
    }

    private function isSameOrigin(Request $request): bool
    {
        $site = $request->headers->get('Sec-Fetch-Site');

        if (null !== $site) {
            return \in_array($site, ['same-origin', 'none'], true);
        }

        $referer = (string) $request->headers->get('Referer');

        return '' !== $referer && parse_url($referer, PHP_URL_HOST) === $request->getHost();
    }
}
