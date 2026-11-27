<?php

declare(strict_types=1);

namespace Dokicasa\Exception;

/**
 * Webhook con firma mancante o non valida, o con un corpo che non e' JSON.
 */
class WebhookSignatureException extends DokicasaException
{
    public function __construct(string $message = 'Firma del webhook non valida', string $errorCode = 'INVALID_SIGNATURE')
    {
        parent::__construct($message, $errorCode);
    }
}
