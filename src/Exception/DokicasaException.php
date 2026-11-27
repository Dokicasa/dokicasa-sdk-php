<?php

declare(strict_types=1);

namespace Dokicasa\Exception;

/**
 * Base di tutti gli errori dell'SDK: chi integra puo' intercettare il caso specifico
 * (es. InsufficientFundsException) o leggere getErrorCode().
 *
 * Il codice applicativo (es. AMOUNT_NOT_ENOUGH) o tecnico (es. TIMEOUT) sta in
 * $errorCode: getCode() di PHP accetta solo interi.
 */
class DokicasaException extends \RuntimeException
{
    public readonly string $errorCode;

    public function __construct(string $message, string $errorCode = 'DOKICASA_ERROR', ?\Throwable $previous = null, int $code = 0)
    {
        parent::__construct($message, $code, $previous);
        $this->errorCode = $errorCode;
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }
}
