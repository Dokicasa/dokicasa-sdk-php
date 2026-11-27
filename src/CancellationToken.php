<?php

declare(strict_types=1);

namespace Dokicasa;

use Dokicasa\Exception\AbortException;

/**
 * Annullamento cooperativo di un'attesa (l'equivalente PHP di AbortSignal).
 *
 * PHP e' sincrono: chi annulla e' una callback (onProgress, un handler di segnale con
 * pcntl, un controllo su un flag in cache...). L'SDK controlla il token prima di ogni
 * chiamata e durante le pause, e lancia AbortException. Una chiamata HTTP gia' partita
 * non viene interrotta: si ferma alla sua fine.
 *
 * ```php
 * $token = new CancellationToken();
 * $dk->scanner->wait($id, ['cancellation' => $token, 'onProgress' => function ($p) use ($token) {
 *     if (userClosedPage()) $token->cancel();
 * }]);
 * ```
 */
final class CancellationToken
{
    private bool $cancelled = false;

    private ?string $reason = null;

    /** @var (\Closure(): bool)|null */
    private readonly ?\Closure $isCancelled;

    /**
     * @param (callable(): bool)|null $isCancelled controllo esterno facoltativo (es. un flag in cache)
     */
    public function __construct(?callable $isCancelled = null)
    {
        $this->isCancelled = $isCancelled !== null ? \Closure::fromCallable($isCancelled) : null;
    }

    public function cancel(?string $reason = null): void
    {
        $this->cancelled = true;
        $this->reason = $reason;
    }

    public function isCancelled(): bool
    {
        if (!$this->cancelled && $this->isCancelled !== null && ($this->isCancelled)() === true) {
            $this->cancelled = true;
        }

        return $this->cancelled;
    }

    /**
     * @throws AbortException se annullato
     */
    public function throwIfCancelled(): void
    {
        if ($this->isCancelled()) {
            throw new AbortException($this->reason ?? 'Operazione annullata');
        }
    }
}
