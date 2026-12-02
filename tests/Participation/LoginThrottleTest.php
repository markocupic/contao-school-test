<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Tests\Participation;

use Markocupic\ContaoSchoolTest\Participation\LoginThrottle;
use PHPUnit\Framework\TestCase;

class LoginThrottleTest extends TestCase
{
    private int $now = 1_000_000;

    public function testFiveFailuresMeanTwoMinutesWaiting(): void
    {
        $throttle = $this->throttle();

        for ($i = 0; $i < 4; ++$i) {
            $throttle->registerFailure('10.0.0.1', 'lea.mueller');
            $this->assertSame(0, $throttle->wait('10.0.0.1', 'lea.mueller'));
        }

        $throttle->registerFailure('10.0.0.1', 'Léa.Müller');
        $this->assertSame(120, $throttle->wait('10.0.0.1', 'lea.mueller'));

        // Other students behind the same IP address (school network) are not affected
        $this->assertSame(0, $throttle->wait('10.0.0.1', 'tim.meier'));
        $this->assertSame(0, $throttle->wait('10.0.0.2', 'lea.mueller'));

        $this->now += 119;
        $this->assertSame(1, $throttle->wait('10.0.0.1', 'lea.mueller'));

        // After 2 minutes: five new attempts
        $this->now += 1;
        $this->assertSame(0, $throttle->wait('10.0.0.1', 'lea.mueller'));

        for ($i = 0; $i < 4; ++$i) {
            $throttle->registerFailure('10.0.0.1', 'lea.mueller');
        }

        $this->assertSame(0, $throttle->wait('10.0.0.1', 'lea.mueller'));
        $throttle->registerFailure('10.0.0.1', 'lea.mueller');
        $this->assertSame(120, $throttle->wait('10.0.0.1', 'lea.mueller'));
    }

    public function testSuccessfulLoginResetsTheCounter(): void
    {
        $throttle = $this->throttle();

        for ($i = 0; $i < 4; ++$i) {
            $throttle->registerFailure('10.0.0.1', 'lea.mueller');
        }

        $throttle->reset('10.0.0.1', 'lea.mueller');
        $throttle->registerFailure('10.0.0.1', 'lea.mueller');
        $this->assertSame(0, $throttle->wait('10.0.0.1', 'lea.mueller'));
    }

    public function testManyUsernamesFromOneAddress(): void
    {
        $throttle = $this->throttle();

        for ($i = 0; $i < 49; ++$i) {
            $throttle->registerFailure('10.0.0.9', 'user'.$i);
        }

        $this->assertSame(0, $throttle->wait('10.0.0.9', 'someone.else'));
        $throttle->registerFailure('10.0.0.9', 'user49');
        $this->assertSame(120, $throttle->wait('10.0.0.9', 'someone.else'));
        $this->assertSame(0, $throttle->wait('10.0.0.8', 'someone.else'));
    }

    public function testOldFailuresAreForgotten(): void
    {
        $throttle = $this->throttle();

        for ($i = 0; $i < 4; ++$i) {
            $throttle->registerFailure('10.0.0.1', 'lea.mueller');
        }

        $this->now += 901;
        $throttle->registerFailure('10.0.0.1', 'lea.mueller');
        $this->assertSame(0, $throttle->wait('10.0.0.1', 'lea.mueller'));
    }

    public function testTheWindowDoesNotGrowWithEveryFailure(): void
    {
        $throttle = $this->throttle();

        // 49 failures of a whole school network spread over 20 minutes: no waiting for anybody
        for ($i = 0; $i < 49; ++$i) {
            $throttle->registerFailure('10.0.0.1', 'kid'.$i);
            $this->now += 25;
        }

        $throttle->registerFailure('10.0.0.1', 'kid49');
        $this->assertSame(0, $throttle->wait('10.0.0.1', 'someone'));
    }

    private function throttle(): LoginThrottle
    {
        $pool = new InMemoryCachePool();
        $clock = fn (): int => $this->now;
        $pool->clock = $clock;

        return new LoginThrottle($pool, $clock);
    }
}
