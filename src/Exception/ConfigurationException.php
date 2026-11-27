<?php

declare(strict_types=1);

namespace Dokicasa\Exception;

/**
 * Configurazione del client non valida (API key mancante, ambiente sconosciuto, client HTTP assente).
 */
class ConfigurationException extends DokicasaException
{
    public function __construct(string $message)
    {
        parent::__construct($message, 'CONFIGURATION_ERROR');
    }
}
