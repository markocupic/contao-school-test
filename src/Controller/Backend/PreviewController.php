<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Controller\Backend;

use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\CoreBundle\Security\DataContainer\ReadAction;
use Doctrine\DBAL\Connection;
use Markocupic\ContaoSchoolTest\Participation\ParticipationStatus;
use Markocupic\ContaoSchoolTest\Participation\PreviewSession;
use Markocupic\ContaoSchoolTest\Task\TaskTranslator;
use Markocupic\ContaoSchoolTest\TestType\TaskKindsInterface;
use Markocupic\ContaoSchoolTest\TestType\TestTypeRegistry;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/**
 * A teacher tries a test from the backend ("Ausprobieren"): the student view without a code,
 * a participation, the lock on leaving or the Safe Exam Browser. The attempt lives in the
 * backend session (PreviewSession), so nothing shows up in the class evaluation.
 */
#[AsController]
#[Route('/contao/school-test/preview/{id}', requirements: ['id' => '\d+'], defaults: ['_scope' => 'backend'])]
final class PreviewController
{
    private const ACTIONS = ['start', 'continue', 'save', 'lock', 'submit', 'restart', 'replace', 'renew'];

    public function __construct(
        private readonly Connection $connection,
        private readonly Security $security,
        private readonly Environment $twig,
        private readonly PreviewSession $preview,
        private readonly PrintController $print,
        private readonly TestTypeRegistry $testTypes,
    ) {
    }

    #[Route('', name: 'markocupic_school_test_preview', methods: ['GET'])]
    public function page(int $id, Request $request): Response
    {
        $test = $this->getTest($id);
        $config = ['preview' => true, 'title' => $test['title'], 'evaluation' => $request->getBasePath().'/contao/school-test/preview/'.$id.'/evaluation'];

        foreach (self::ACTIONS as $action) {
            $config[$action] = $request->getBasePath().'/contao/school-test/preview/'.$id.'/'.$action;
        }

        $response = new Response($this->twig->render('@MarkocupicContaoSchoolTest/backend/preview.html.twig', [
            'test' => $test,
            'config' => $config,
        ]));
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    #[Route('/evaluation', name: 'markocupic_school_test_preview_evaluation', methods: ['GET'])]
    public function evaluation(int $id, Request $request): Response
    {
        $test = $this->getTest($id);
        $row = $this->preview->row($request->getSession(), $test);

        if (!$row) {
            return new Response('<!DOCTYPE html><meta charset="utf-8"><p style="font:16px sans-serif;padding:2em">Noch kein Vorschau-Versuch vorhanden. Löse den Test zuerst in der Vorschau.</p>', 404);
        }

        $response = new Response($this->print->renderEvaluation($test, [$this->print->sheet($row)], true));
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    #[Route('/{action}', name: 'markocupic_school_test_preview_api', requirements: ['action' => 'start|continue|save|lock|submit|restart|replace|renew'], defaults: ['_token_check' => false], methods: ['POST'])]
    public function api(int $id, string $action, Request $request): JsonResponse
    {
        // JSON only: a plain form post from another site cannot reach these endpoints
        if ('lock' !== $action && !str_starts_with((string) $request->headers->get('Content-Type'), 'application/json')) {
            throw new BadRequestHttpException('JSON expected.');
        }

        $test = $this->getTest($id);
        $session = $request->getSession();
        $data = json_decode((string) $request->getContent(), true);
        $data = \is_array($data) ? $data : [];
        $lang = TaskTranslator::normalize($data['lang'] ?? null);

        $curate = $this->curateStatus($test);

        // «Gleiche Aufgaben für alle» and nobody has started: the preview shows (and stores) the
        // tasks the class will get, so single tasks can be replaced
        if ('ok' === $curate && '' === (string) ($test['tasks'] ?? '') && \in_array($action, ['start', 'continue', 'restart'], true)) {
            $test = $this->storeTasks($test, $this->generate($test));
        }

        $payload = match ($action) {
            'replace' => $this->replace($test, $curate, $request, $data, $lang),
            'renew' => 'ok' === $curate ? $this->preview->restart($session, $this->storeTasks($test, $this->generate($test)), $lang) : $this->locked($curate),
            'start' => $this->preview->start($session, $test, $lang),
            'continue' => $this->preview->continue($session, $test, $lang),
            'save' => $this->preview->save($session, $test, $data['answers'] ?? []),
            'submit' => $this->preview->submit($session, $test, $data['answers'] ?? []),
            'restart' => $this->preview->restart($session, $test, $lang),
            // Leaving the page does not lock a preview, it only keeps the answers
            'lock' => \is_array($data['answers'] ?? null) ? $this->preview->save($session, $test, $data['answers']) : ['state' => 'ok'],
        };

        // Running attempt: may the teacher replace tasks (and if not, why)?
        if ('running' === ($payload['state'] ?? null)) {
            $payload['curate'] = $this->curateStatus($this->getTest($id));
        }

        $response = new JsonResponse($payload);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }

    /**
     * Replace task $data['task'] of section $data['section'] in the stored tasks of the test.
     */
    private function replace(array $test, string $curate, Request $request, array $data, string $lang): array
    {
        if ('ok' !== $curate) {
            return $this->locked($curate);
        }

        $si = (int) ($data['section'] ?? -1);
        $ti = (int) ($data['task'] ?? -1);
        $sections = json_decode((string) $test['tasks'], true);

        if (!\is_array($sections) || !isset($sections[$si]['tasks'][$ti])) {
            return ['state' => 'error', 'error' => 'unknown_task', 'message' => 'Diese Aufgabe gibt es nicht (mehr). Lade die Vorschau neu.'];
        }

        $task = $this->preview->newTask($test, $sections, $si);

        if (!$task) {
            return ['state' => 'error', 'error' => 'no_task', 'message' => 'Für diesen Bereich liess sich keine andere Aufgabe erzeugen. Speichere den Test einmal und versuche es nochmals.'];
        }

        $sections[$si]['tasks'][$ti] = $task;
        $test = $this->storeTasks($test, $sections, (string) $test['tasks']);

        return $this->preview->adopt($request->getSession(), $test, $data['answers'] ?? [], 's'.$si.'t'.$ti, $lang);
    }

    /**
     * ok: tasks can be replaced; individual: every student gets own random tasks; started:
     * somebody has started (or finished) the test; type: the test type has no kinds.
     */
    private function curateStatus(array $test): string
    {
        if (!$test['sameTasks']) {
            return 'individual';
        }

        if ((int) $this->connection->fetchOne('SELECT COUNT(*) FROM tl_st_participation WHERE pid = ? AND status != ?', [(int) $test['id'], ParticipationStatus::OPEN]) > 0) {
            return 'started';
        }

        return $this->testTypes->has((string) $test['type']) && $this->testTypes->get((string) $test['type']) instanceof TaskKindsInterface ? 'ok' : 'type';
    }

    private function locked(string $curate): array
    {
        return ['state' => 'error', 'error' => 'tasks_locked', 'message' => match ($curate) {
            'started' => 'Jemand hat den Test schon gestartet: die Aufgaben lassen sich nicht mehr austauschen.',
            'individual' => 'Ohne «Gleiche Aufgaben für alle» erhält jedes Kind eigene Zufallsaufgaben: Austauschen ist nicht nötig.',
            default => 'Bei diesem Testtyp lassen sich die Aufgaben nicht austauschen.',
        }];
    }

    private function generate(array $test): array
    {
        return $this->testTypes->get((string) $test['type'])->generate($test);
    }

    /**
     * Write the tasks to the test. With $expected only if nobody changed them in the meantime.
     */
    private function storeTasks(array $test, array $sections, string|null $expected = null): array
    {
        $json = json_encode($sections, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);

        if (null === $expected) {
            $this->connection->update('tl_st_test', ['tasks' => $json], ['id' => (int) $test['id']]);
        } else {
            $this->connection->executeStatement('UPDATE tl_st_test SET tasks = ? WHERE id = ? AND tasks = ?', [$json, (int) $test['id'], $expected]);
        }

        $test['tasks'] = (string) $this->connection->fetchOne('SELECT tasks FROM tl_st_test WHERE id = ?', [(int) $test['id']]);

        return $test;
    }

    private function getTest(int $id): array
    {
        if (!$this->security->isGranted(ContaoCorePermissions::USER_CAN_ACCESS_MODULE, 'st_tests')) {
            throw new AccessDeniedHttpException('No access to the school tests module.');
        }

        $test = $this->connection->fetchAssociative('SELECT * FROM tl_st_test WHERE id = ?', [$id]);

        if (!$test) {
            throw new NotFoundHttpException(\sprintf('Test ID %d not found.', $id));
        }

        // Only the owner of the test (or an admin), see Security\TestVoter
        if (!$this->security->isGranted(ContaoCorePermissions::DC_PREFIX.'tl_st_test', new ReadAction('tl_st_test', $test))) {
            throw new AccessDeniedHttpException(\sprintf('Not allowed to read test ID %d.', $id));
        }

        return $this->print->decodeTest($test);
    }
}
