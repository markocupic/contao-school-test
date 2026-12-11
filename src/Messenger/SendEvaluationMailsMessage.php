<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Messenger;

use Contao\CoreBundle\Messenger\Message\JobIdAwareMessageInterface;
use Contao\CoreBundle\Messenger\Message\JobIdAwareMessageTrait;
use Symfony\Component\Messenger\Attribute\AsMessage;

/**
 * «Auswertung an alle senden»: the mails still to be sent of a run (Contao job). The handler
 * sends a batch and dispatches a new message for the rest.
 */
#[AsMessage('contao_prio_normal')]
final class SendEvaluationMailsMessage implements JobIdAwareMessageInterface
{
    use JobIdAwareMessageTrait;

    /**
     * @param array<int, string> $recipients participation ID => name, still to be sent
     * @param string             $baseUrl    scheme, host and base path of the backend (for the link in the mail)
     * @param string             $replyTo    e-mail address of the teacher
     * @param string             $teacher    name of the teacher
     * @param int                $total      number of mails of the whole run (progress)
     */
    public function __construct(
        public readonly int $testId,
        public readonly string $mode,
        public readonly int $startedAt,
        public readonly array $recipients,
        public readonly int $total,
        public readonly string $baseUrl = '',
        public readonly string $replyTo = '',
        public readonly string $teacher = '',
    ) {
    }

    /**
     * @param array<int, string> $recipients
     */
    public function withRecipients(array $recipients): self
    {
        $message = new self($this->testId, $this->mode, $this->startedAt, $recipients, $this->total, $this->baseUrl, $this->replyTo, $this->teacher);
        $message->setJobId($this->getJobId());

        return $message;
    }
}
