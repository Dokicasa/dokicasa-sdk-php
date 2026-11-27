<?php

declare(strict_types=1);

namespace Dokicasa\Exception;

/**
 * Tempo scaduto: della singola chiamata HTTP o dell'attesa di una ricerca.
 */
class TimeoutException extends DokicasaException
{
    public function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 'TIMEOUT', $previous);
    }
}
