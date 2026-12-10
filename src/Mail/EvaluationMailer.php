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

use Contao\Config;
use Contao\CoreBundle\Framework\ContaoFramework;
use Contao\CoreBundle\String\SimpleTokenParser;
use Contao\StringUtil;
use Doctrine\DBAL\Connection;
use Markocupic\ContaoSchoolTest\Grading\GradeCalculator;
use Markocupic\ContaoSchoolTest\Participation\ParticipationStatus;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Sends a personal link to the evaluation of one finished test to the student's e-mail address
 * (EvaluationLink, page: Controller\Api\EvaluationLinkController). The mail has no attachment.
 * Sender: the admin address of the installation, reply address: the teacher.
 * Language, subject, text and lifetime of the link come from the bundle configuration (evaluation_mail).
 */
class EvaluationMailer
{
    public function __construct(
        private readonly Connection $connection,
        private readonly MailerInterface $mailer,
        private readonly EvaluationLink $link,
        private readonly UrlGeneratorInterface $router,
        private readonly SimpleTokenParser $tokenParser,
        private readonly ContaoFramework $framework,
        private readonly string $language,
        private readonly string|null $subject,
        private readonly string|null $text,
    ) {
    }

    /**
     * Only a finished test can be sent, and only to a student with an e-mail address.
     */
    public static function canSend(array $participation, string $email): bool
    {
        return ParticipationStatus::FINISHED === ($participation['status'] ?? null) && '' !== trim($email);
    }

    /**
     * @param string $replyTo e-mail address of the teacher
     * @param string $teacher name of the teacher (token ##teacher##)
     *
     * @return string the address the evaluation was sent to
     */
    public function send(int $participationId, string $replyTo = '', string $teacher = ''): string
    {
        $participation = $this->connection->fetchAssociative('SELECT * FROM tl_st_participation WHERE id = ?', [$participationId]);

        if (!$participation) {
            throw new EvaluationMailException('Die Teilnahme wurde nicht gefunden.');
        }

        if (ParticipationStatus::FINISHED !== $participation['status']) {
            throw new EvaluationMailException('Der Test ist noch nicht abgegeben.');
        }

        $student = $this->connection->fetchAssociative('SELECT * FROM tl_st_student WHERE id = ?', [$participation['student']]) ?: [];
        $to = trim(StringUtil::decodeEntities((string) ($student['email'] ?? '')));

        if ('' === $to) {
            throw new EvaluationMailException('Bei dieser Schülerin bzw. diesem Schüler ist keine E-Mail-Adresse hinterlegt.');
        }

        if (false === filter_var($to, FILTER_VALIDATE_EMAIL)) {
            throw new EvaluationMailException(\sprintf('Die E-Mail-Adresse «%s» ist ungültig.', $to));
        }

        $test = $this->connection->fetchAssociative('SELECT * FROM tl_st_test WHERE id = ?', [$participation['pid']]);

        if (!$test) {
            throw new EvaluationMailException('Der Test wurde nicht gefunden.');
        }

        $from = $this->sender();
        $now = time();
        $until = $this->link->validUntil($now);

        // From here on an earlier link no longer works
        $token = $this->link->issue($participationId, $now);

        $tokens = $this->tokens($test, $participation, $student, $teacher) + [
            'link' => $this->router->generate('markocupic_school_test_evaluation_link', ['token' => $token], UrlGeneratorInterface::ABSOLUTE_URL),
            'valid_until' => null === $until ? '' : date('d.m.Y', $until),
        ];

        $email = (new Email())
            ->from($from)
            ->to($to)
            ->subject($this->tokenParser->parse(EvaluationTexts::subject($this->language, $this->subject), $tokens))
            ->text($this->tokenParser->parse(EvaluationTexts::text($this->language, $this->text, null !== $until), $tokens))
        ;

        if ('' !== $replyTo && false !== filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
            $email->replyTo('' !== $teacher ? new Address($replyTo, $teacher) : new Address($replyTo));
        }

        try {
            $this->mailer->send($email);
        } catch (\Throwable $e) {
            // Nothing was sent: the link and the «gesendet am» of the mail before stay as they were
            $this->connection->update('tl_st_participation', [
                'evaluationToken' => (string) ($participation['evaluationToken'] ?? ''),
                'mailSentAt' => (int) ($participation['mailSentAt'] ?? 0),
            ], ['id' => $participationId]);

            throw $e;
        }

        return $to;
    }

    /**
     * Plain text values (Contao stores input HTML-encoded).
     *
     * @return array<string, string>
     */
    private function tokens(array $test, array $participation, array $student, string $teacher): array
    {
        $plain = static fn (mixed $value): string => trim(StringUtil::decodeEntities((string) $value));

        return [
            'firstname' => $plain($student['firstname'] ?? ''),
            'lastname' => $plain($student['lastname'] ?? ''),
            'test' => $plain($test['title'] ?? ''),
            'subject' => $plain($test['subject'] ?? ''),
            'class' => $plain($this->connection->fetchOne('SELECT title FROM tl_st_class WHERE id = ?', [$test['class'] ?? 0])),
            'points' => (string) (int) $participation['points'],
            'max_points' => (string) (int) $participation['maxPoints'],
            'grade' => GradeCalculator::format($participation['grade']),
            'teacher' => $plain($teacher),
        ];
    }

    /**
     * Admin address of the installation («Name [mail@example.org]» or just the address).
     */
    private function sender(): Address
    {
        $this->framework->initialize();

        [$name, $address] = StringUtil::splitFriendlyEmail((string) $this->framework->getAdapter(Config::class)->get('adminEmail'));

        if ('' === (string) $address || false === filter_var($address, FILTER_VALIDATE_EMAIL)) {
            throw new EvaluationMailException('In den Contao-Einstellungen ist keine gültige E-Mail-Adresse des Systemadministrators hinterlegt (Absender).');
        }

        return new Address($address, (string) $name);
    }
}
