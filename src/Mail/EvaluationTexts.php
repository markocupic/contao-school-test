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

namespace Markocupic\ContaoSchoolTest\Mail;

use Markocupic\ContaoSchoolTest\Task\TaskTranslator;

/**
 * Texts of the evaluation mail and of the PDF in the four languages of the frontend.
 * The language is set in the bundle configuration (evaluation_mail.language), subject and
 * text of the mail can be replaced there (evaluation_mail.subject / evaluation_mail.text).
 */
final class EvaluationTexts
{
    /**
     * Simple tokens in subject and text: ##firstname##, ##lastname##, ##test##, ##subject##,
     * ##class##, ##points##, ##max_points##, ##grade##, ##teacher##.
     */
    public const SUBJECT = [
        'de' => 'Deine Auswertung: ##test##',
        'fr' => 'Ton évaluation : ##test##',
        'it' => 'La tua valutazione: ##test##',
        'en' => 'Your evaluation: ##test##',
    ];

    public const TEXT = [
        'de' => <<<'TXT'
            Hallo ##firstname##

            Im Anhang findest du die Auswertung zum Test «##test##» als PDF.

            Schau dir in Ruhe an, welche Aufgaben du richtig gelöst hast und wo noch Fehler passiert sind. Bei den falschen Antworten steht jeweils die richtige Lösung.

            Wenn du Fragen hast, kannst du einfach auf diese E-Mail antworten oder mich in der nächsten Lektion ansprechen.

            Freundliche Grüsse
            ##teacher##
            TXT,
        'fr' => <<<'TXT'
            Bonjour ##firstname##

            Tu trouves en pièce jointe l'évaluation du test «##test##» au format PDF.

            Regarde tranquillement quels exercices tu as résolus correctement et où il y a encore des erreurs. Pour les réponses fausses, la bonne solution est indiquée.

            Si tu as des questions, tu peux simplement répondre à cet e-mail ou m'en parler à la prochaine leçon.

            Meilleures salutations
            ##teacher##
            TXT,
        'it' => <<<'TXT'
            Ciao ##firstname##

            In allegato trovi la valutazione del test «##test##» in formato PDF.

            Guarda con calma quali esercizi hai risolto correttamente e dove ci sono ancora errori. Per le risposte sbagliate è indicata la soluzione corretta.

            Se hai domande, puoi semplicemente rispondere a questa e-mail o parlarmene alla prossima lezione.

            Cordiali saluti
            ##teacher##
            TXT,
        'en' => <<<'TXT'
            Hello ##firstname##

            Attached you will find the evaluation of the test «##test##» as a PDF.

            Take your time to see which tasks you solved correctly and where there are still mistakes. Wrong answers are shown together with the correct solution.

            If you have any questions, just reply to this e-mail or talk to me in the next lesson.

            Kind regards
            ##teacher##
            TXT,
    ];

    /**
     * Labels of the PDF.
     */
    public const LABELS = [
        'de' => ['evaluation' => 'Auswertung', 'class' => 'Klasse', 'handedIn' => 'abgegeben am', 'grade' => 'Note', 'points' => '%d von %d Punkten', 'p' => 'P.'],
        'fr' => ['evaluation' => 'Évaluation', 'class' => 'Classe', 'handedIn' => 'rendu le', 'grade' => 'Note', 'points' => '%d points sur %d', 'p' => 'pts'],
        'it' => ['evaluation' => 'Valutazione', 'class' => 'Classe', 'handedIn' => 'consegnato il', 'grade' => 'Nota', 'points' => '%d punti su %d', 'p' => 'pt.'],
        'en' => ['evaluation' => 'Evaluation', 'class' => 'Class', 'handedIn' => 'handed in on', 'grade' => 'Grade', 'points' => '%d of %d points', 'p' => 'pts'],
    ];

    public static function subject(string $language, string|null $custom = null): string
    {
        return '' !== trim((string) $custom) ? trim((string) $custom) : self::SUBJECT[TaskTranslator::normalize($language)];
    }

    public static function text(string $language, string|null $custom = null): string
    {
        return '' !== trim((string) $custom) ? trim((string) $custom) : self::TEXT[TaskTranslator::normalize($language)];
    }

    /**
     * @return array<string, string>
     */
    public static function labels(string $language): array
    {
        return self::LABELS[TaskTranslator::normalize($language)];
    }
}
