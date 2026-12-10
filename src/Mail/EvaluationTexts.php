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
 * Texts of the evaluation mail and of the student's evaluation page in the four languages of
 * the frontend. The language is set in the bundle configuration (evaluation_mail.language),
 * subject and text of the mail can be replaced there (evaluation_mail.subject / .text).
 */
final class EvaluationTexts
{
    /**
     * Simple tokens in subject and text: ##firstname##, ##lastname##, ##test##, ##subject##,
     * ##class##, ##points##, ##max_points##, ##grade##, ##teacher##, ##link##, ##valid_until##.
     */
    public const SUBJECT = [
        'de' => 'Deine Auswertung: ##test##',
        'fr' => 'Ton évaluation : ##test##',
        'it' => 'La tua valutazione: ##test##',
        'en' => 'Your evaluation: ##test##',
    ];

    /**
     * {validity} is the sentence of VALIDITY, or nothing for links without a limit.
     */
    public const TEXT = [
        'de' => <<<'TXT'
            Hallo ##firstname##

            Die Auswertung zum Test «##test##» ist bereit. Über diesen persönlichen Link kannst du sie ansehen und ausdrucken:

            ##link##

            {validity}Gib ihn nicht weiter: Wer den Link kennt, kann deine Auswertung sehen.

            Schau dir in Ruhe an, welche Aufgaben du richtig gelöst hast und wo noch Fehler passiert sind. Bei den falschen Antworten steht jeweils die richtige Lösung.

            Wenn du Fragen hast, kannst du einfach auf diese E-Mail antworten oder mich in der nächsten Lektion ansprechen.

            Freundliche Grüsse
            ##teacher##
            TXT,
        'fr' => <<<'TXT'
            Bonjour ##firstname##

            L'évaluation du test «##test##» est prête. Ce lien personnel te permet de la consulter et de l'imprimer :

            ##link##

            {validity}Ne le transmets pas : toute personne qui connaît le lien peut voir ton évaluation.

            Regarde tranquillement quels exercices tu as résolus correctement et où il y a encore des erreurs. Pour les réponses fausses, la bonne solution est indiquée.

            Si tu as des questions, tu peux simplement répondre à cet e-mail ou m'en parler à la prochaine leçon.

            Meilleures salutations
            ##teacher##
            TXT,
        'it' => <<<'TXT'
            Ciao ##firstname##

            La valutazione del test «##test##» è pronta. Con questo link personale puoi guardarla e stamparla:

            ##link##

            {validity}Non inoltrarlo: chi conosce il link può vedere la tua valutazione.

            Guarda con calma quali esercizi hai risolto correttamente e dove ci sono ancora errori. Per le risposte sbagliate è indicata la soluzione corretta.

            Se hai domande, puoi semplicemente rispondere a questa e-mail o parlarmene alla prossima lezione.

            Cordiali saluti
            ##teacher##
            TXT,
        'en' => <<<'TXT'
            Hello ##firstname##

            The evaluation of the test «##test##» is ready. With this personal link you can view and print it:

            ##link##

            {validity}Do not pass it on: anyone who knows the link can see your evaluation.

            Take your time to see which tasks you solved correctly and where there are still mistakes. Wrong answers are shown together with the correct solution.

            If you have any questions, just reply to this e-mail or talk to me in the next lesson.

            Kind regards
            ##teacher##
            TXT,
    ];

    public const VALIDITY = [
        'de' => 'Der Link ist bis am ##valid_until## gültig. ',
        'fr' => "Le lien est valable jusqu'au ##valid_until##. ",
        'it' => 'Il link è valido fino al ##valid_until##. ',
        'en' => 'The link is valid until ##valid_until##. ',
    ];

    /**
     * Labels of the student's evaluation page.
     */
    public const LABELS = [
        'de' => ['title' => 'Deine Auswertung', 'print' => 'Drucken', 'class' => 'Klasse', 'handedIn' => 'abgegeben am', 'points' => '%d von %d Punkten', 'p' => 'P.', 'gone' => 'Dieser Link ist nicht mehr gültig. Frage deine Lehrperson nach einem neuen Link.'],
        'fr' => ['title' => 'Ton évaluation', 'print' => 'Imprimer', 'class' => 'Classe', 'handedIn' => 'rendu le', 'points' => '%d points sur %d', 'p' => 'pts', 'gone' => "Ce lien n'est plus valable. Demande un nouveau lien à ton enseignante ou ton enseignant."],
        'it' => ['title' => 'La tua valutazione', 'print' => 'Stampa', 'class' => 'Classe', 'handedIn' => 'consegnato il', 'points' => '%d punti su %d', 'p' => 'pt.', 'gone' => 'Questo link non è più valido. Chiedi un nuovo link alla tua insegnante o al tuo insegnante.'],
        'en' => ['title' => 'Your evaluation', 'print' => 'Print', 'class' => 'Class', 'handedIn' => 'handed in on', 'points' => '%d of %d points', 'p' => 'pts', 'gone' => 'This link is no longer valid. Ask your teacher for a new link.'],
    ];

    public static function subject(string $language, string|null $custom = null): string
    {
        return '' !== trim((string) $custom) ? trim((string) $custom) : self::SUBJECT[TaskTranslator::normalize($language)];
    }

    /**
     * @param bool $limited the link ends on a date (##valid_until## has a value)
     */
    public static function text(string $language, string|null $custom = null, bool $limited = true): string
    {
        if ('' !== trim((string) $custom)) {
            $text = trim((string) $custom);

            // The mail is useless without the link
            return str_contains($text, '##link##') ? $text : $text."\n\n##link##";
        }

        $language = TaskTranslator::normalize($language);

        return str_replace('{validity}', $limited ? self::VALIDITY[$language] : '', self::TEXT[$language]);
    }

    /**
     * @return array<string, string>
     */
    public static function labels(string $language): array
    {
        return self::LABELS[TaskTranslator::normalize($language)];
    }
}
