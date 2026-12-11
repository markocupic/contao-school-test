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
use Contao\CoreBundle\Csrf\ContaoCsrfTokenManager;
use Contao\CoreBundle\Exception\AccessDeniedException;
use Contao\CoreBundle\Exception\RedirectResponseException;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\CoreBundle\Job\Jobs;
use Contao\CoreBundle\Security\DataContainer\UpdateAction;
use Contao\DataContainer;
use Contao\Message;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Markocupic\ContaoSchoolTest\Mail\BulkEvaluationMail;
use Markocupic\ContaoSchoolTest\Mail\EvaluationMailer;
use Markocupic\ContaoSchoolTest\Mail\EvaluationMailException;
use Markocupic\ContaoSchoolTest\Messenger\SendEvaluationMailsMessage;
use Markocupic\ContaoSchoolTest\Participation\ParticipationReset;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Twig\Environment;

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
        private readonly BulkEvaluationMail $bulkMail,
        private readonly Jobs $jobs,
        private readonly Environment $twig,
        private readonly ContaoCsrfTokenManager $csrfTokenManager,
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
     * «Auswertung an alle senden» (global operation of the participation list): a page with the
     * choice (only to everybody without an evaluation or to everybody again) and who gets a mail;
     * «Versand starten» creates a Contao job and sends the mails one by one in the background
     * (Messenger\SendEvaluationMailsHandler). Can be started again any time, but not while a run
     * of the same test is still going on.
     */
    public function mailAll(DataContainer|null $dc = null): string
    {
        $request = $this->requestStack->getCurrentRequest();
        $test = $this->connection->fetchAssociative('SELECT * FROM tl_st_test WHERE id = ?', [(int) $request?->query->get('id')]);

        if (!$request || !$test) {
            throw new \RuntimeException('Test not found.');
        }

        // Owner of the test or admin (Security\TestVoter)
        if (!$this->security->isGranted(ContaoCorePermissions::DC_PREFIX.'tl_st_test', new UpdateAction('tl_st_test', $test, ['evaluationMailJob' => 'run']))) {
            throw new AccessDeniedException(\sprintf('Not allowed to send the evaluations of test ID %d.', (int) $test['id']));
        }

        $testId = (int) $test['id'];
        $lang = $GLOBALS['TL_LANG']['tl_st_participation'] ?? [];
        $mode = \in_array($request->request->get('mode'), BulkEvaluationMail::MODES, true) ? (string) $request->request->get('mode') : BulkEvaluationMail::MODE_UNSENT;
        $running = $this->bulkMail->runningJob($testId);

        if ($request->isMethod('POST') && 'st_mail_all' === $request->request->get('FORM_SUBMIT')) {
            // Only from the backend itself (the request token is checked by Contao)
            if (!$this->isSameOrigin($request)) {
                throw new AccessDeniedException('This operation is only possible from the backend.');
            }

            if (null !== $running) {
                Message::addError($lang['mailAllRunning'] ?? 'Der Versand läuft bereits.');
            } else {
                $count = $this->startRun($request, $test, $mode);

                0 === $count
                    ? Message::addInfo($lang['mailAllNobody'] ?? 'Niemand bekommt eine Mail.')
                    : Message::addConfirmation(\sprintf($lang['mailAllStarted'] ?? '%d', $count));
            }

            $this->backToList($request, ['pid' => $testId]);
        }

        $back = $this->router->generate('contao_backend', array_filter([
            'do' => 'st_tests',
            'table' => 'tl_st_participation',
            'id' => $testId,
            'ref' => $request->attributes->get('_contao_referer_id'),
        ]));

        return $this->twig->render('@MarkocupicContaoSchoolTest/backend/mail_all.html.twig', [
            'title' => BulkEvaluationMail::plain($test['title']),
            'back' => $back,
            'running' => null !== $running,
            'modes' => array_map(fn (string $m): array => ['mode' => $m] + $this->bulkMail->recipients($testId, $m), BulkEvaluationMail::MODES),
            'request_token' => $this->csrfTokenManager->getDefaultTokenValue(),
            'lang' => $lang,
        ]);
    }

    /**
     * @return int number of mails to send
     */
    private function startRun(Request $request, array $test, string $mode): int
    {
        $testId = (int) $test['id'];
        $now = time();
        $recipients = $this->bulkMail->recipients($testId, $mode, $now);

        if (!$recipients['send']) {
            return 0;
        }

        $user = $this->security->getUser();
        $title = BulkEvaluationMail::plain($test['title']);

        // The skipped ones are part of the report from the start
        $job = $this->jobs->createUserJob(BulkEvaluationMail::JOB_TYPE)->withMetadata([
            'testId' => $testId,
            'title' => $title,
            'mode' => $mode,
            'log' => BulkEvaluationMail::skippedLog($recipients['skipped']),
        ]);
        $this->jobs->persist($job);
        $this->bulkMail->lock($testId, $job->getUuid());

        $message = new SendEvaluationMailsMessage(
            $testId,
            $mode,
            $now,
            $recipients['send'],
            \count($recipients['send']),
            $request->getSchemeAndHttpHost().$request->getBasePath(),
            $user instanceof BackendUser ? (string) $user->email : '',
            $user instanceof BackendUser ? StringUtil::decodeEntities((string) $user->name) : '',
        );

        try {
            $this->jobs->dispatchJob($message, $job);
        } catch (\Throwable $e) {
            // Queue not available: no half-started run that blocks the test
            $this->bulkMail->unlock($testId, $job->getUuid());
            $this->jobs->removeJob($job);

            throw $e;
        }

        return \count($recipients['send']);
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

    /**
     * @param array{pid: int|string} $row
     */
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
