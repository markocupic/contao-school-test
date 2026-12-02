<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Participation;

use Psr\Cache\CacheItemPoolInterface;

/**
 * Protection against guessing codes: after 5 failed logins (username and code, resume code)
 * the student waits 2 minutes, then has 5 new attempts.
 *
 * Counted per IP address and username, so a class behind one IP address (school network) does
 * not lock out everybody because of one student. In addition the IP address as a whole waits
 * 2 minutes after 50 failed logins, against trying many usernames.
 */
final class LoginThrottle
{
    public const MAX_FAILURES = 5;

    public const MAX_FAILURES_IP = 50;

    public const WAIT = 120;

    /**
     * Failures are counted in a window of 15 minutes from the first one.
     */
    private const WINDOW = 900;

    /**
     * @var \Closure(): int
     */
    private readonly \Closure $clock;

    public function __construct(
        private readonly CacheItemPoolInterface $cache,
        \Closure|null $clock = null,
    ) {
        $this->clock = $clock ?? static fn (): int => time();
    }

    /**
     * Seconds to wait before the next attempt, 0 if logging in is allowed.
     */
    public function wait(string $ip, string $username): int
    {
        $now = ($this->clock)();
        $wait = 0;

        foreach (array_keys($this->keys($ip, $username)) as $key) {
            $state = $this->state($key);
            $wait = max($wait, $state['until'] - $now);
        }

        return max(0, $wait);
    }

    public function registerFailure(string $ip, string $username): void
    {
        $now = ($this->clock)();

        foreach ($this->keys($ip, $username) as $key => $max) {
            $state = $this->state($key);

            // Still waiting: the attempt was refused before, nothing to count
            if ($state['until'] > $now) {
                continue;
            }

            // Fixed window from the first failure: later failures do not make it longer
            if ($now - $state['since'] >= self::WINDOW) {
                $state = ['n' => 0, 'until' => 0, 'since' => $now];
            }

            ++$state['n'];

            if ($state['n'] >= $max) {
                $state = ['n' => 0, 'until' => $now + self::WAIT, 'since' => $now + self::WAIT];
            }

            $item = $this->cache->getItem($key);
            $item->set($state);
            $item->expiresAfter(max(1, max($state['until'], $state['since'] + self::WINDOW) - $now));
            $this->cache->save($item);
        }
    }

    /**
     * Successful login: the failures of this student are forgotten.
     */
    public function reset(string $ip, string $username): void
    {
        $this->cache->deleteItem(array_key_first($this->keys($ip, $username)));
    }

    /**
     * Cache key => allowed failures.
     *
     * @return array<string, int>
     */
    private function keys(string $ip, string $username): array
    {
        return [
            'school_test_fail_'.hash('sha256', $ip."\0".Username::normalize($username)) => self::MAX_FAILURES,
            'school_test_fail_ip_'.hash('sha256', $ip) => self::MAX_FAILURES_IP,
        ];
    }

    /**
     * @return array{n: int, until: int, since: int}
     */
    private function state(string $key): array
    {
        $item = $this->cache->getItem($key);
        $value = $item->isHit() ? $item->get() : null;

        return \is_array($value) ? ['n' => (int) ($value['n'] ?? 0), 'until' => (int) ($value['until'] ?? 0), 'since' => (int) ($value['since'] ?? 0)] : ['n' => 0, 'until' => 0, 'since' => 0];
    }
}
