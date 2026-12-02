<?php

declare(strict_types=1);

/*
 * This file is part of Contao School Test.
 *
 * (c) Marko Cupic <m.cupic@gmx.ch>
 * @license MIT
 */

namespace Markocupic\ContaoSchoolTest\Tests\Participation;

use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;

/**
 * PSR-6 pool in memory with a clock for the expiry (tests only).
 */
final class InMemoryCachePool implements CacheItemPoolInterface
{
    /** @var array<string, array{0: mixed, 1: int|null}> */
    public array $data = [];

    /**
     * @var \Closure(): int
     */
    public \Closure $clock;

    public function __construct()
    {
        $this->clock = static fn (): int => time();
    }

    public function getItem(string $key): CacheItemInterface
    {
        $hit = isset($this->data[$key]) && (null === $this->data[$key][1] || $this->data[$key][1] > ($this->clock)());

        return new class($key, $hit ? $this->data[$key][0] : null, $hit) implements CacheItemInterface {
            public int|null $expires = null;

            public function __construct(private string $key, private mixed $value, private bool $hit)
            {
            }

            public function getKey(): string
            {
                return $this->key;
            }

            public function get(): mixed
            {
                return $this->value;
            }

            public function isHit(): bool
            {
                return $this->hit;
            }

            public function set(mixed $value): static
            {
                $this->value = $value;

                return $this;
            }

            public function expiresAt(\DateTimeInterface|null $expiration): static
            {
                return $this;
            }

            public function expiresAfter(\DateInterval|int|null $time): static
            {
                $this->expires = \is_int($time) ? $time : null;

                return $this;
            }
        };
    }

    public function getItems(array $keys = []): iterable
    {
        return array_map($this->getItem(...), $keys);
    }

    public function hasItem(string $key): bool
    {
        return $this->getItem($key)->isHit();
    }

    public function clear(): bool
    {
        $this->data = [];

        return true;
    }

    public function deleteItem(string $key): bool
    {
        unset($this->data[$key]);

        return true;
    }

    public function deleteItems(array $keys): bool
    {
        foreach ($keys as $key) {
            unset($this->data[$key]);
        }

        return true;
    }

    public function save(CacheItemInterface $item): bool
    {
        $this->data[$item->getKey()] = [$item->get(), null === $item->expires ? null : ($this->clock)() + $item->expires];

        return true;
    }

    public function saveDeferred(CacheItemInterface $item): bool
    {
        return $this->save($item);
    }

    public function commit(): bool
    {
        return true;
    }
}
