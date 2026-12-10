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

namespace Markocupic\ContaoSchoolTest\Pdf;

use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Dompdf\Dompdf;
use Dompdf\Options;
use Markocupic\ContaoSchoolTest\Controller\Backend\PrintController;
use Markocupic\ContaoSchoolTest\Mail\EvaluationTexts;
use Markocupic\ContaoSchoolTest\Task\TaskTranslator;
use Twig\Environment;

/**
 * Evaluation sheet of one student as a PDF (attachment of the evaluation mail). Same content as
 * the sheet of the print page (PrintController::sheet()), in a layout Dompdf can render:
 * tables instead of flexbox, drawings as SVG images (SvgEmbedder).
 */
class EvaluationPdf
{
    public function __construct(
        private readonly Connection $connection,
        private readonly Environment $twig,
        private readonly PrintController $print,
        private readonly TaskTranslator $translator,
    ) {
    }

    /**
     * @param array  $test          record of tl_st_test
     * @param array  $participation record of tl_st_participation
     * @param string $language      de, fr, it or en: labels, titles, task texts and units
     */
    public function render(array $test, array $participation, string $language = TaskTranslator::DEFAULT): string
    {
        $dompdf = new Dompdf($this->options());
        $dompdf->loadHtml($this->html($test, $participation, $language), 'UTF-8');
        $dompdf->setPaper('A4');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /**
     * The page Dompdf renders (public for tests and for a look at the layout in the browser).
     */
    public function html(array $test, array $participation, string $language = TaskTranslator::DEFAULT): string
    {
        $language = TaskTranslator::normalize($language);
        $participation['studentName'] = StringUtil::decodeEntities((string) ($participation['studentName'] ?? ''));

        $html = $this->twig->render('@MarkocupicContaoSchoolTest/backend/evaluation_pdf.html.twig', [
            'test' => $this->print->decodeTest($test),
            'class' => StringUtil::decodeEntities((string) $this->connection->fetchOne('SELECT title FROM tl_st_class WHERE id = ?', [$test['class'] ?? 0])),
            's' => $this->translate($this->print->sheet($participation), $language),
            'label' => EvaluationTexts::labels($language),
            'lang' => $language,
        ]);

        return SvgEmbedder::embed($html);
    }

    /**
     * Titles, questions and units in the configured language. Tasks are stored in German; hints
     * below drawings stay German (like on the print page).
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

    private function options(): Options
    {
        $options = new Options();
        // Nothing is loaded from the network or the file system: the page has no external resources
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        // Bundled with Dompdf, has all signs of the tasks (·, –, °, ′, ≈)
        $options->setDefaultFont('DejaVu Sans');

        return $options;
    }
}
