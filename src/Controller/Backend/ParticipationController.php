<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Controller\Backend;

use Contao\BackendUser;
use Contao\CoreBundle\Exception\AccessDeniedException;
use Contao\CoreBundle\Exception\RedirectResponseException;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\CoreBundle\Security\DataContainer\UpdateAction;
use Contao\DataContainer;
use Contao\Message;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Markocupic\ContaoSchoolTest\Mail\EvaluationMailer;
use Markocupic\ContaoSchoolTest\Mail\EvaluationMailException;
use Markocupic\ContaoSchoolTest\Participation\ParticipationReset;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Operations in the participation list (see contao/config/config.php):
 * «Zurücksetzen» (key=reset): the student can start the test again from the beginning.
 * «Auswertung senden» (key=mail): a personal link to the evaluation by e-mail to the student.
 */
class ParticipationController
{
    public function __construct(
        private readonly Connection $connection,
        private readonly RequestStack $requestStack,
        private readonly Security $security,
        private readonly ParticipationReset $reset,
        private readonly UrlGeneratorInterface $router,
        private readonly EvaluationMailer $evaluationMailer,
    ) {
    }

    public function reset(DataContainer|null $dc = null): string
    {
        [$request, $row] = $this->participation(['status' => 'open']);

        $this->reset->reset((int) $row['id']);

        $this->backToList($request, $row);
    }

    /**
     * Sender is the admin address, the reply goes to the logged-in teacher. Why a mail could
     * not be sent (no address, test not handed in, mail server) is shown as a message in the list.
     */
    public function mail(DataContainer|null $dc = null): string
    {
        [$request, $row] = $this->participation(['mailSentAt' => time()]);

        $user = $this->security->getUser();
        $name = StringUtil::decodeEntities((string) $row['studentName']);
        $lang = $GLOBALS['TL_LANG']['tl_st_participation'] ?? [];

        try {
            $to = $this->evaluationMailer->send(
                (int) $row['id'],
                $user instanceof BackendUser ? (string) $user->email : '',
                $user instanceof BackendUser ? StringUtil::decodeEntities((string) $user->name) : '',
            );

            Message::addConfirmation(\sprintf($lang['mailSent'] ?? '%s: %s', StringUtil::specialchars($name), StringUtil::specialchars($to)));
        } catch (EvaluationMailException|TransportExceptionInterface $e) {
            Message::addError(\sprintf($lang['mailFailed'] ?? '%s: %s', StringUtil::specialchars($name), StringUtil::specialchars($e->getMessage())));
        }

        $this->backToList($request, $row);
    }

    /**
     * The participation of the request, checked: called from the backend itself and by the owner
     * of the test or an admin.
     *
     * @param array<string, mixed> $change what the operation changes (for the voter)
     *
     * @return array{0: Request, 1: array<string, mixed>}
     */
    private function participation(array $change): array
    {
        $request = $this->requestStack->getCurrentRequest();
        $id = (int) $request?->query->get('id');
        $row = $this->connection->fetchAssociative('SELECT * FROM tl_st_participation WHERE id = ?', [$id]);

        if (!$request || !$row) {
            throw new \RuntimeException(\sprintf('Participation ID %d not found.', $id));
        }

        // Only clicks from the backend itself (a link on another site must not reset tests or send mails)
        if (!$this->isSameOrigin($request)) {
            throw new AccessDeniedException('This operation is only possible from the backend.');
        }

        // Owner of the test or admin (Security\ParticipationVoter)
        if (!$this->security->isGranted(ContaoCorePermissions::DC_PREFIX.'tl_st_participation', new UpdateAction('tl_st_participation', $row, $change))) {
            throw new AccessDeniedException(\sprintf('Not allowed to change participation ID %d.', $id));
        }

        return [$request, $row];
    }

    private function backToList(Request $request, array $row): never
    {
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
