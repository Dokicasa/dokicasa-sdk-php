<?php

declare(strict_types=1);

namespace Dokicasa\Exception;

/**
 * Operazione annullata dal chiamante (CancellationToken o onProgress che restituisce false).
 */
class AbortException extends DokicasaException
{
    public function __construct(string $message = 'Operazione annullata', ?\Throwable $previous = null)
    {
        parent::__construct($message, 'ABORTED', $previous);
    }
}
