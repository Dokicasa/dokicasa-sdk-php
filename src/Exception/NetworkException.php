<?php

declare(strict_types=1);

namespace Dokicasa\Exception;

/**
 * La richiesta HTTP non e' arrivata (rete, DNS, TLS...).
 */
class NetworkException extends DokicasaException
{
    public function __construct(string $message, ?\Throwable $previous = null)
    {
        parent::__construct($message, 'NETWORK_ERROR', $previous);
    }
}
