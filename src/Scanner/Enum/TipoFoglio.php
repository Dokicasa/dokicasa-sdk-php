<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Enum;

/**
 * Foglio intero o mappe limitrofe.
 */
enum TipoFoglio: string
{
    /** Foglio intero */
    case Intero = 'INTERO';
    /** Mappe limitrofe */
    case MappeLimitrofe = 'MAPPE_LIMITROFE';

    /** Etichetta leggibile, in italiano. */
    public function label(): string
    {
        return match ($this) {
            self::Intero => 'Foglio intero',
            self::MappeLimitrofe => 'Mappe limitrofe',
        };
    }
}
