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

namespace Markocupic\ContaoSchoolTest\Controller\Api;

use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Markocupic\ContaoSchoolTest\Controller\Backend\PrintController;
use Markocupic\ContaoSchoolTest\Mail\EvaluationLink;
use Markocupic\ContaoSchoolTest\Mail\EvaluationTexts;
use Markocupic\ContaoSchoolTest\Task\TaskTranslator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Twig\Environment;

/**
 * The student's evaluation sheet behind the personal link of the evaluation mail
 * (Mail\EvaluationMailer). No login: whoever has the token sees this one sheet and nothing
 * else. Unknown, expired and reset tokens all get the same 404 page.
 */
#[AsController]
#[Route('/_school_test/evaluation/{token}', name: 'markocupic_school_test_evaluation_link', requirements: ['token' => EvaluationLink::TOKEN_PATTERN], defaults: ['_scope' => 'frontend', '_token_check' => false], methods: ['GET'])]
final class EvaluationLinkController
{
    public function __construct(
        private readonly Connection $connection,
        private readonly Environment $twig,
        private readonly EvaluationLink $link,
        private readonly PrintController $print,
        private readonly TaskTranslator $translator,
        private readonly string $language,
    ) {
    }

    public function __invoke(string $token): Response
    {
        $language = TaskTranslator::normalize($this->language);
        $label = EvaluationTexts::labels($language);
        $participation = $this->link->find($token);
        $test = $participation ? $this->connection->fetchAssociative('SELECT * FROM tl_st_test WHERE id = ?', [$participation['pid']]) : false;

        if (!$participation || !$test) {
            return $this->protect(new Response($this->twig->render('@MarkocupicContaoSchoolTest/backend/evaluation_student.html.twig', [
                'label' => $label,
                'lang' => $language,
                's' => null,
            ]), Response::HTTP_NOT_FOUND));
        }

        $participation['studentName'] = StringUtil::decodeEntities((string) $participation['studentName']);

        return $this->protect(new Response($this->twig->render('@MarkocupicContaoSchoolTest/backend/evaluation_student.html.twig', [
            'label' => $label,
            'lang' => $language,
            'test' => $this->print->decodeTest($test),
            'class' => StringUtil::decodeEntities((string) $this->connection->fetchOne('SELECT title FROM tl_st_class WHERE id = ?', [$test['class']])),
            's' => $this->translate($this->print->sheet($participation), $language),
        ])));
    }

    /**
     * Titles, questions and units in the configured language. Tasks are stored in German; hints
     * below drawings stay German (like on the print page of the backend).
     */
    private function translate(array $sheet, string $language): array
    {
        if (TaskTranslator::DEFAULT === $language) {
            return $sheet;
        }

        $t = $this->translator;

        foreach ($sheet['sections'] as &$section) {
            $section['title'] = $t->text((string) $section['title'], $language);

            foreach ($section['tasks'] as &$task) {
                $task['q'] = $t->question((string) $task['q'], $language);

                foreach (['given', 'solution', 'table'] as $key) {
                    $task[$key] = $t->units((string) $task[$key], $language);
                }
            }
            unset($task);
        }
        unset($section);

        return $sheet;
    }

    /**
     * Not in caches, not in search engines, and the token does not leak through the Referer.
     */
    private function protect(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Referrer-Policy', 'no-referrer');

        return $response;
    }
}
