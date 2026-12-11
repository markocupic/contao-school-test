<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Messenger;

use Contao\CoreBundle\Job\Job;
use Contao\CoreBundle\Job\Jobs;
use Markocupic\ContaoSchoolTest\Mail\BulkEvaluationMail;
use Markocupic\ContaoSchoolTest\Mail\EvaluationMailer;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Messenger\Attribute\AsMessageHandler;
use Symfony\Component\Routing\RequestContext;

/**
 * Sends the evaluation mails of a run one by one over the same connection, with a pause in
 * between, BATCH mails per message (then a new message for the rest, so a big class never
 * reaches the time limit of PHP). Progress and a log are kept in the Contao job; at the end the
 * report is attached to the job and the lock of the test is released.
 */
#[AsMessageHandler]
class SendEvaluationMailsHandler
{
    public const BATCH = 20;

    /**
     * @param int $pause milliseconds between two mails
     */
    public function __construct(
        private readonly Jobs $jobs,
        private readonly BulkEvaluationMail $bulk,
        private readonly EvaluationMailer $mailer,
        #[Autowire('%markocupic_contao_school_test.evaluation_mail.bulk_pause%')]
        private readonly int $pause = 1000,
        #[Autowire(service: 'router.request_context')]
        private readonly RequestContext|null $context = null,
    ) {
    }

    public function __invoke(SendEvaluationMailsMessage $message): void
    {
        $job = $this->jobs->getByUuid($message->getJobId());

        // Job deleted in the backend or already done: nothing more to send
        if (!$job || $job->isCompleted()) {
            $this->bulk->unlock($message->testId, $message->getJobId());

            return;
        }

        $job = $job->markPending();
        $metadata = $job->getMetadata();
        // Latest state per participation («p12»), also when a message is processed twice
        $log = $metadata['log'] ?? [];
        $recipients = $message->recipients;
        $batch = \array_slice($recipients, 0, self::BATCH, true);
        $rest = \array_slice($recipients, self::BATCH, null, true);
        $restore = $this->useBaseUrl($message->baseUrl);

        try {
            $first = true;

            foreach ($batch as $id => $name) {
                $key = 'p'.$id;

                if (!$this->bulk->isDue((int) $id, $message->mode, $message->startedAt)) {
                    $log[$key] ??= [$name, BulkEvaluationMail::SKIPPED, 'nicht mehr fällig (inzwischen gesendet oder geändert)'];
                } else {
                    if (!$first && $this->pause > 0) {
                        usleep($this->pause * 1000);
                    }

                    $first = false;

                    try {
                        $log[$key] = [$name, BulkEvaluationMail::SENT, $this->mailer->send((int) $id, $message->replyTo, $message->teacher)];
                    } catch (\Throwable $e) {
                        // No address, mail server …: noted, the others still get their mail
                        $log[$key] = [$name, BulkEvaluationMail::FAILED, $e->getMessage()];
                    }
                }

                $done = \count(array_filter(array_keys($log), static fn (string|int $k): bool => str_starts_with((string) $k, 'p')));
                $job = $job->withMetadata(['log' => $log] + $metadata)->withProgressFromAmounts(min($done, $message->total), max(1, $message->total));
                $this->jobs->persist($job);
            }
        } finally {
            $restore();
        }

        if ($rest) {
            $this->jobs->dispatchJob($message->withRecipients($rest), $job);

            return;
        }

        $this->finish($job, $message, $log);
    }

    /**
     * @param array<string, array{0: string, 1: string, 2: string}> $log
     */
    private function finish(Job $job, SendEvaluationMailsMessage $message, array $log): void
    {
        $metadata = $job->getMetadata();
        $log = array_values($log);
        $report = BulkEvaluationMail::report((string) ($metadata['title'] ?? ''), $message->mode, $message->startedAt, $log);
        $failed = [];
        $sent = 0;

        foreach ($log as [$name, $state, $detail]) {
            if (BulkEvaluationMail::FAILED === $state) {
                $failed[] = $name.': '.$detail;
            }

            $sent += BulkEvaluationMail::SENT === $state ? 1 : 0;
        }

        try {
            $this->jobs->addAttachment($job, 'versandprotokoll-'.date('Y-m-d-His', $message->startedAt).'.txt', $report);
        } catch (\Throwable) {
            // The report stays in the metadata of the job
        }

        $job = $job->withMetadata(['report' => $report] + $metadata)->withWarnings($failed);

        // Not a single mail went out: failed (e.g. mail server not reachable)
        $this->jobs->persist($failed && 0 === $sent ? $job->markFailed($failed) : $job->markCompleted());
        $this->bulk->unlock($message->testId, $message->getJobId());
    }

    /**
     * The link in the mail points to the site the run was started from, also when the
     * message is processed on the command line (messenger:consume via cron).
     *
     * @return \Closure(): void restores the context
     */
    private function useBaseUrl(string $baseUrl): \Closure
    {
        $parts = parse_url($baseUrl);

        if (!$this->context || empty($parts['host'])) {
            return static function (): void {
            };
        }

        $context = $this->context;
        $before = [$context->getScheme(), $context->getHost(), $context->getHttpPort(), $context->getHttpsPort(), $context->getBaseUrl()];
        $scheme = $parts['scheme'] ?? 'https';
        $context->setScheme($scheme);
        $context->setHost($parts['host']);

        if (isset($parts['port'])) {
            'https' === $scheme ? $context->setHttpsPort($parts['port']) : $context->setHttpPort($parts['port']);
        }

        $context->setBaseUrl(rtrim($parts['path'] ?? '', '/'));

        return static function () use ($context, $before): void {
            [$scheme, $host, $http, $https, $base] = $before;
            $context->setScheme($scheme);
            $context->setHost($host);
            $context->setHttpPort($http);
            $context->setHttpsPort($https);
            $context->setBaseUrl($base);
        };
    }
}
