<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Tests\Mail;

use Markocupic\ContaoSchoolTest\Mail\EvaluationMailer;
use Markocupic\ContaoSchoolTest\Mail\EvaluationTexts;
use Markocupic\ContaoSchoolTest\Participation\ParticipationStatus;
use Markocupic\ContaoSchoolTest\Task\TaskTranslator;
use PHPUnit\Framework\TestCase;

class EvaluationMailTest extends TestCase
{
    public function testOnlyFinishedTestsOfStudentsWithAnAddress(): void
    {
        $this->assertTrue(EvaluationMailer::canSend(['status' => ParticipationStatus::FINISHED], 'anna@example.org'));
        $this->assertFalse(EvaluationMailer::canSend(['status' => ParticipationStatus::FINISHED], ''));
        $this->assertFalse(EvaluationMailer::canSend(['status' => ParticipationStatus::FINISHED], '  '));

        foreach ([ParticipationStatus::OPEN, ParticipationStatus::RUNNING, ParticipationStatus::LOCKED] as $status) {
            $this->assertFalse(EvaluationMailer::canSend(['status' => $status], 'anna@example.org'), $status);
        }

        $this->assertFalse(EvaluationMailer::canSend([], 'anna@example.org'));
    }

    public function testBuiltInTextsInEveryLanguage(): void
    {
        foreach (TaskTranslator::LANGUAGES as $lang) {
            $text = EvaluationTexts::text($lang);

            $this->assertStringContainsString('##test##', EvaluationTexts::subject($lang), $lang);
            $this->assertStringContainsString('##firstname##', $text, $lang);
            $this->assertStringContainsString("\n\n##link##\n\n", $text, 'the link on a line of its own');
            $this->assertStringContainsString('##valid_until##', $text, $lang);
            $this->assertStringContainsString('##teacher##', $text, $lang);
            $this->assertStringNotContainsString("\n ", $text, 'no indentation in the mail');
            $this->assertStringNotContainsString('{validity}', $text, $lang);
            $this->assertSame(['title', 'print', 'class', 'handedIn', 'points', 'p', 'gone'], array_keys(EvaluationTexts::labels($lang)), $lang);
        }

        $this->assertStringStartsWith('Hallo ##firstname##', EvaluationTexts::text('de'));
        $this->assertSame(EvaluationTexts::text('de'), EvaluationTexts::text('xx'), 'unknown language: German');
    }

    public function testLinkWithoutLimit(): void
    {
        foreach (TaskTranslator::LANGUAGES as $lang) {
            $text = EvaluationTexts::text($lang, null, false);

            $this->assertStringNotContainsString('##valid_until##', $text, $lang);
            $this->assertStringNotContainsString('{validity}', $text, $lang);
            $this->assertStringContainsString('##link##', $text, $lang);
        }
    }

    public function testConfiguredTextsWin(): void
    {
        $this->assertSame('Test ##test##', EvaluationTexts::subject('de', ' Test ##test## '));
        $this->assertSame("Hoi ##firstname##\n##link##", EvaluationTexts::text('fr', "Hoi ##firstname##\n##link##"));
        $this->assertSame(EvaluationTexts::SUBJECT['fr'], EvaluationTexts::subject('fr', ''));
        $this->assertSame(EvaluationTexts::text('it'), EvaluationTexts::text('it', '  '));
    }

    public function testConfiguredTextWithoutLinkGetsOne(): void
    {
        $this->assertSame("Hoi ##firstname##\n\n##link##", EvaluationTexts::text('de', 'Hoi ##firstname##'));
    }
}
