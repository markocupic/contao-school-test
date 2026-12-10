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

    public function testFileName(): void
    {
        $this->assertSame('Auswertung_Kopfrechnen-1_Mueller-Meier_Lea.pdf', EvaluationMailer::fileName(['test' => 'Kopfrechnen 1', 'lastname' => 'Müller-Meier', 'firstname' => 'Léa']));
        $this->assertSame('Auswertung_Brueche-Prozente_Muster.pdf', EvaluationMailer::fileName(['test' => 'Brüche / Prozente', 'lastname' => 'Muster', 'firstname' => '']));
        $this->assertSame('Auswertung.pdf', EvaluationMailer::fileName([]));
    }

    public function testBuiltInTextsInEveryLanguage(): void
    {
        foreach (TaskTranslator::LANGUAGES as $lang) {
            $this->assertStringContainsString('##test##', EvaluationTexts::subject($lang), $lang);
            $this->assertStringContainsString('##firstname##', EvaluationTexts::text($lang), $lang);
            $this->assertStringContainsString('##teacher##', EvaluationTexts::text($lang), $lang);
            $this->assertStringNotContainsString("\n ", EvaluationTexts::text($lang), 'no indentation in the mail');
            $this->assertSame(['evaluation', 'class', 'handedIn', 'grade', 'points', 'p'], array_keys(EvaluationTexts::labels($lang)), $lang);
        }

        $this->assertStringStartsWith('Hallo ##firstname##', EvaluationTexts::text('de'));
        $this->assertSame(EvaluationTexts::text('de'), EvaluationTexts::text('xx'), 'unknown language: German');
    }

    public function testConfiguredTextsWin(): void
    {
        $this->assertSame('Test ##test##', EvaluationTexts::subject('de', ' Test ##test## '));
        $this->assertSame('Hoi ##firstname##', EvaluationTexts::text('fr', 'Hoi ##firstname##'));
        $this->assertSame(EvaluationTexts::SUBJECT['fr'], EvaluationTexts::subject('fr', ''));
        $this->assertSame(EvaluationTexts::TEXT['it'], EvaluationTexts::text('it', null));
    }
}
