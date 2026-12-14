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

namespace Markocupic\ContaoSchoolTest\Controller\Backend;

use Contao\CoreBundle\Exception\ResponseException;
use Contao\CoreBundle\Exception\AccessDeniedException;
use Contao\CoreBundle\Security\ContaoCorePermissions;
use Contao\CoreBundle\Security\DataContainer\ReadAction;
use Contao\DataContainer;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Markocupic\ContaoSchoolTest\Grading\GradeCalculator;
use Markocupic\ContaoSchoolTest\Participation\ParticipationStatus;
use Markocupic\ContaoSchoolTest\Participation\ParticipationSynchronizer;
use Markocupic\ContaoSchoolTest\Task\AnswerChecker;
use Markocupic\ContaoSchoolTest\Task\Evaluator;
use Markocupic\ContaoSchoolTest\Task\Excel\ExcelHtml;
use Markocupic\ContaoSchoolTest\Task\Geometry\BoardSvg;
use Markocupic\ContaoSchoolTest\Task\Geometry\SymmetryGenerator;
use Markocupic\ContaoSchoolTest\Task\Power\PowerHtml;
use Markocupic\ContaoSchoolTest\Task\SolutionRenderer;
use Markocupic\ContaoSchoolTest\Task\TaskPresenter;
use Markocupic\ContaoSchoolTest\Task\Triangle\TriangleGenerator;
use Markocupic\ContaoSchoolTest\Task\Triangle\TriangleGeometry;
use Markocupic\ContaoSchoolTest\Task\Triangle\TriangleSvg;
use Markocupic\ContaoSchoolTest\Task\Util;
use Markocupic\ContaoSchoolTest\Task\WorksheetRenderer;
use Markocupic\ContaoSchoolTest\TestType\TestTypeRegistry;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpFoundation\Response;
use Twig\Environment;

/**
 * Printable pages, opened from the test list in the backend
 * (key=codesheet / key=evaluation / key=worksheet, see contao/config/config.php).
 * Contao checks the module permissions before calling these methods.
 */
class PrintController
{
    public function __construct(
        private readonly Connection $connection,
        private readonly RequestStack $requestStack,
        private readonly Environment $twig,
        private readonly ParticipationSynchronizer $synchronizer,
        private readonly Evaluator $evaluator,
        private readonly SolutionRenderer $solutions,
        private readonly BoardSvg $board,
        private readonly Security $security,
        private readonly TestTypeRegistry $testTypes,
        private readonly WorksheetRenderer $worksheet,
    ) {
    }

    public function codeSheet(DataContainer|null $dc = null): string
    {
        $test = $this->getTest();
        $this->synchronizer->sync((int) $test['id']);

        $this->send($this->twig->render('@MarkocupicContaoSchoolTest/backend/codesheet.html.twig', [
            'test' => $test,
            'class' => $this->getClassTitle($test),
            'participations' => $this->getParticipations((int) $test['id']),
        ]));
    }

    public function evaluation(DataContainer|null $dc = null): string
    {
        $test = $this->getTest();
        $this->synchronizer->sync((int) $test['id']);
        $sheets = array_map($this->sheet(...), $this->getParticipations((int) $test['id']));

        $this->send($this->renderEvaluation($test, $sheets));
    }

    /**
     * Paper version of the test to write in, with a solution sheet. «Gleiche Aufgaben für alle»:
     * the shared tasks (generated and stored now if nobody has started), so paper and online
     * test are the same. Otherwise new random tasks on every call.
     */
    public function worksheet(DataContainer|null $dc = null): string
    {
        $test = $this->getTest();

        if (!$this->testTypes->has((string) $test['type'])) {
            throw new \RuntimeException('Dieser Testtyp ist nicht installiert.');
        }

        $shared = (bool) $test['sameTasks'];
        $json = (string) ($test['tasks'] ?? '');

        if ($shared && '' === $json) {
            $this->connection->executeStatement(
                "UPDATE tl_st_test SET tasks = ? WHERE id = ? AND (tasks IS NULL OR tasks = '')",
                [json_encode($this->testTypes->get((string) $test['type'])->generate($test), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), $test['id']],
            );
            $json = (string) $this->connection->fetchOne('SELECT tasks FROM tl_st_test WHERE id = ?', [$test['id']]);
        }

        $sections = $shared ? (json_decode($json, true) ?: []) : $this->testTypes->get((string) $test['type'])->generate($test);
        $out = [];
        $max = 0;

        foreach ($sections as $section) {
            $tasks = [];
            $points = 0;

            foreach ($section['tasks'] as $task) {
                $points += (int) ($task['points'] ?? 1);
                $tasks[] = [
                    'q' => $task['q'],
                    'wide' => WorksheetRenderer::isWide($task),
                    'blank' => $this->worksheet->blank($task),
                    'solution' => $this->worksheet->solution($task),
                    'points' => (int) ($task['points'] ?? 1),
                ];
            }

            $max += $points;
            $out[] = ['title' => $section['title'], 'instruction' => $this->worksheet->instruction($section), 'points' => $points, 'tasks' => $tasks];
        }

        $this->send($this->twig->render('@MarkocupicContaoSchoolTest/backend/worksheet.html.twig', [
            'test' => $test,
            'class' => $this->getClassTitle($test),
            'sections' => $out,
            'max' => $max,
            'pointsForSix' => (int) $test['pointsForSix'] ?: $max,
            'shared' => $shared,
        ]));
    }

    /**
     * Evaluation sheets of the given participations (test record already decoded). $preview:
     * only the sheet, without the class overview.
     */
    public function renderEvaluation(array $test, array $sheets, bool $preview = false): string
    {
        return $this->twig->render('@MarkocupicContaoSchoolTest/backend/evaluation.html.twig', [
            'test' => $test,
            'class' => $this->getClassTitle($test),
            'sheets' => $sheets,
            'gradeStep' => $GLOBALS['TL_LANG']['tl_st_test']['gradeStepOptions'][$test['gradeStep']] ?? $test['gradeStep'],
            'preview' => $preview,
        ]);
    }

    /**
     * One evaluation sheet: every task with the answer, the solution and the points.
     */
    public function sheet(array $row): array
    {
        $sections = json_decode((string) $row['tasks'], true) ?: [];
        $answers = json_decode((string) $row['answers'], true) ?: [];
        $result = $sections ? $this->evaluator->evaluate($sections, $answers) : null;
        $outSections = [];

        foreach ($sections as $si => $section) {
            $tasks = [];

            foreach ($section['tasks'] as $ti => $task) {
                $r = $result['sections'][$si]['tasks'][$ti];
                $given = $answers[TaskPresenter::key($si, $ti)] ?? null;
                $tasks[] = [
                    'q' => $task['q'],
                    'isTable' => 'table' === $task['a']['type'],
                    'figure' => match ($task['a']['type']) {
                        'points' => $this->renderBoard($task['a'], $given, $r['correct']),
                        'triangle' => $this->renderTriangle($task['a'], $given, $r['correct']),
                        'symmetry' => SymmetryGenerator::svg($task['a'], Evaluator::symmetryAnswer($given), $r['correct']),
                        'angles' => $task['a']['solSvg'].$this->renderAngles($task['a'], \is_array($given) ? $given : [], $r['correct']),
                        'cloze', 'sort' => '<div class="st-cloze">'.PowerHtml::evaluation($task['a'], $given, $r['correct']).'</div>',
                        'terms' => ($task['a']['svg'] ?? '').$this->renderTerms($task['a'], \is_array($given) ? $given : [], $r['correct']),
                        'formula' => ExcelHtml::evaluation($task['a'], \is_array($given) ? $given : [], $r['correct']),
                        default => '',
                    },
                    'legend' => 'symmetry' === $task['a']['type'] ? 'Lösung grün gestrichelt (Achsen) und grüner Kreis (Zentrum) · Achsen und Z des Kindes: grün richtig, rot falsch' : ('triangle' === $task['a']['type'] ? 'Lösung grün gestrichelt auf die Seite AB gelegt · Seiten: grün alle drei als Strecken gezeichnet, rot nicht' : ('sort' === $task['a']['type'] ? '1 Punkt pro richtig geordnetem Nachbarpaar' : ('points' === $task['a']['type'] ? 'Lösung grün gestrichelt'.(empty($task['a']['draw']['free']) ? '' : ', Kreise: '.(string) round((float) ($task['a']['tol'] ?? 0.6) * 5, 1).' mm Toleranz').' · gesetzte Punkte: grün richtig, rot falsch'.(empty($task['a']['draw']['ggb']) ? '' : ' · Strecken: grün richtig verbunden, rot falsch') : ''))),
                    'table' => 'table' === $task['a']['type'] ? $this->renderTable($task['a'], \is_array($given) ? $given : [], $r['correct']) : '',
                    'given' => $this->renderGiven($task['a'], $given),
                    'solution' => $this->solutions->solution($task['a']),
                    'points' => $r['points'],
                    'max' => $r['max'],
                ];
            }

            $outSections[] = [
                'letter' => \chr(65 + $si),
                'title' => $section['title'],
                'points' => $result['sections'][$si]['points'],
                'max' => $result['sections'][$si]['max'],
                'tasks' => $tasks,
            ];
        }

        return [
            'row' => $row,
            'finished' => ParticipationStatus::FINISHED === $row['status'],
            'statusLabel' => $GLOBALS['TL_LANG']['tl_st_participation']['statusOptions'][$row['status']] ?? $row['status'],
            'grade' => GradeCalculator::format($row['grade']),
            'sections' => $outSections,
        ];
    }

    private function send(string $html): never
    {
        $response = new Response($html);
        $response->headers->set('Cache-Control', 'no-store, private');

        throw new ResponseException($response);
    }

    private function getTest(): array
    {
        $id = (int) $this->requestStack->getCurrentRequest()?->query->get('id');
        $test = $this->connection->fetchAssociative('SELECT * FROM tl_st_test WHERE id = ?', [$id]);

        if (!$test) {
            throw new \RuntimeException(\sprintf('Test ID %d not found.', $id));
        }

        // Only the owner of the test (or an admin), see Security\TestVoter
        if (!$this->security->isGranted(ContaoCorePermissions::DC_PREFIX.'tl_st_test', new ReadAction('tl_st_test', $test))) {
            throw new AccessDeniedException(\sprintf('Not allowed to read test ID %d.', $id));
        }

        return $this->decodeTest($test);
    }

    /**
     * Contao stores input HTML-encoded, Twig escapes again: decode first to avoid "&amp;#40;".
     */
    public function decodeTest(array $test): array
    {
        foreach (['title', 'subject', 'codeSheetNote'] as $field) {
            $test[$field] = StringUtil::decodeEntities((string) ($test[$field] ?? ''));
        }

        return $test;
    }

    private function getClassTitle(array $test): string
    {
        return StringUtil::decodeEntities((string) $this->connection->fetchOne('SELECT title FROM tl_st_class WHERE id = ?', [$test['class']]));
    }

    private function getParticipations(int $testId): array
    {
        $rows = $this->connection->fetchAllAssociative("SELECT p.*, COALESCE(s.username, '') AS username FROM tl_st_participation p LEFT JOIN tl_st_student s ON s.id = p.student WHERE p.pid = ? ORDER BY p.studentName", [$testId]);

        foreach ($rows as &$row) {
            $row['studentName'] = StringUtil::decodeEntities((string) $row['studentName']);
        }

        return $rows;
    }

    /**
     * Answers of an angle task: right ones plain, wrong ones struck through with the solution.
     */
    private function renderAngles(array $a, array $given, array $correct): string
    {
        $out = [];

        foreach ($a['fields'] as $i => $f) {
            $v = trim((string) ($given[$i] ?? ''));
            $shown = '' === $v ? '–' : StringUtil::specialchars($v).$f['unit'];
            $out[] = $f['label'].' = '.(!empty($correct[$i]) ? '<span class="okv">'.$shown.'</span>' : '<s>'.$shown.'</s> <b>'.Util::fmt($a['v'][$i]).$f['unit'].'</b>');
        }

        return '<div class="angans">'.implode(' · ', $out).'</div>';
    }

    /**
     * Terms: every field with the student's answer, the solution next to wrong ones.
     */
    private function renderTerms(array $a, array $given, array $correct): string
    {
        $out = [];

        foreach ($a['fields'] as $i => $f) {
            $v = $a['v'][$i];
            $raw = trim((string) ($given[$i] ?? ''));

            if (isset($v['choice'])) {
                $shown = '' === $raw ? '–' : ((int) $raw ? 'Produktterm' : 'Summenterm');
            } else {
                $shown = '' === $raw ? '–' : StringUtil::specialchars($raw).($f['unit'] ?? '');
            }

            $answer = !empty($correct[$i]) ? '<span class="okv">'.$shown.'</span>' : '<s>'.$shown.'</s> <b>'.$v['show'].'</b>';
            $out[] = '<div>'.trim(($f['prompt'] ?? '').' '.$answer).'</div>';
        }

        return '<div class="angans">'.implode('', $out).'</div>';
    }

    private function renderGiven(array $a, mixed $given): string
    {
        if ('rat' === $a['type']) {
            $v = \is_scalar($given) ? trim((string) $given) : '';

            return '' === $v ? '–' : '<i>x</i> = '.StringUtil::specialchars($v);
        }

        if ('num' === $a['type']) {
            $v = \is_scalar($given) ? trim((string) $given) : '';

            return '' === $v ? '–' : StringUtil::specialchars($v).$this->solutions->suffix($a);
        }

        // Triangle: the given measures as the student's triangle has them
        if ('triangle' === $a['type']) {
            $m = AnswerChecker::triangleMeasures(\is_array($given) ? $given : []);

            if (null === $m) {
                return '–';
            }

            $generator = new TriangleGenerator();

            return implode(', ', array_map(static fn (array $g): string => $generator->measure($g['k'], round($m[$g['k']], \in_array($g['k'], TriangleGeometry::ANGLES, true) ? 1 : 2)), $a['given']));
        }

        if ('frac' === $a['type']) {
            $g = \is_array($given) ? $given : [];
            $w = trim((string) ($g['w'] ?? ''));
            $n = trim((string) ($g['n'] ?? ''));
            $d = trim((string) ($g['d'] ?? ''));
            $html = StringUtil::specialchars($w);

            if ('' !== $n || '' !== $d) {
                $html .= Util::f(StringUtil::specialchars($n ?: '?'), StringUtil::specialchars($d ?: '?'));
            }

            return '' === $html ? '–' : $html;
        }

        return '';
    }

    private function renderTable(array $a, array $given, array $correct): string
    {
        $cell = static function (array $c, int $i, string $row) use ($given, $correct): string {
            $txt = $c[$row] ?? '';

            if (!empty($c['ref'])) {
                return '<td class="ref">'.$txt.'</td>';
            }

            if (($c['ask'] ?? '') !== $row) {
                return '<td>'.$txt.'</td>';
            }

            $g = trim((string) ($given[$i] ?? ''));

            if (!empty($correct[$i])) {
                return '<td class="ok">'.StringUtil::specialchars($g).'&nbsp;'.StringUtil::specialchars($c['unit']).'</td>';
            }

            return '<td class="bad"><s>'.('' === $g ? '–' : StringUtil::specialchars($g)).'</s><br><b>'.$c['show'].'</b></td>';
        };

        $top = '';
        $bot = '';

        foreach ($a['cols'] as $i => $c) {
            $top .= $cell($c, $i, 'top');
            $bot .= $cell($c, $i, 'bot');
        }

        return '<table class="pt"><tr><th>'.StringUtil::specialchars($a['name']).'</th>'.$top.'</tr><tr><th>Anteil in %</th>'.$bot.'</tr></table>';
    }

    /**
     * Drawing with the solution and the student's points (GeoGebra: also the segments).
     */
    private function renderBoard(array $a, mixed $given, array $correct): string
    {
        $points = Evaluator::gridPoints($given, \count($a['img']), $a['draw']['grid'], !empty($a['draw']['free']));
        $edges = empty($a['draw']['ggb']) ? null : Evaluator::edges($given, $points);

        return $this->board->render($a, $points, $correct, $edges);
    }

    private function renderTriangle(array $a, mixed $given, array $correct): string
    {
        $points = Evaluator::triangleAnswer($given);

        $svg = (new TriangleSvg())->render($a, \array_slice($points, 0, 3), $points[3], (bool) end($correct));

        return $svg.'<div class="legend">Gegeben: '.$this->solutions->solution($a).' · gemessen im Dreieck des Kindes: '.$this->renderGiven($a, $given).'</div>';
    }
}
