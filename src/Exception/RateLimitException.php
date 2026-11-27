<?php

declare(strict_types=1);

namespace Dokicasa\Exception;

/**
 * 429: troppe richieste. retryAfterSeconds() dice quando riprovare (null se il server non lo dice).
 */
class RateLimitException extends ApiException
{
    public function __construct(
        string $message,
        string $errorCode,
        int $status,
        mixed $body,
        string $method,
        string $url,
        private readonly ?int $retryAfterSeconds = null,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $errorCode, $status, $body, $method, $url, $previous);
    }

    public function retryAfterSeconds(): ?int
    {
        return $this->retryAfterSeconds;
    }
}
