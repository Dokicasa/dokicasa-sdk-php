<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Support;

/**
 * Tempo finto: sleep() fa avanzare l'orologio senza aspettare davvero.
 */
final class FakeClock
{
    public float $now = 1_000_000.0;

    /** @var list<int> */
    public array $sleeps = [];

    /** @var (\Closure(int): void)|null chiamata a ogni pausa (es. per annullare a meta' attesa) */
    public ?\Closure $onSleep = null;

    public function sleep(int $ms): void
    {
        $this->sleeps[] = $ms;
        $this->now += $ms;
        if ($this->onSleep !== null) {
            ($this->onSleep)($ms);
        }
    }

    public function now(): float
    {
        return $this->now;
    }

    public function elapsed(): float
    {
        return $this->now - 1_000_000.0;
    }
}
