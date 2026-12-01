<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Enum;

/**
 * Tipo di visura.
 */
enum TipoVisura: string
{
    /** Analitica */
    case Analitica = 'ANALITICA';
    /** Sintetica */
    case Sintetica = 'SINTETICA';
    /** Completa */
    case Completa = 'COMPLETA';

    /** Etichetta leggibile, in italiano. */
    public function label(): string
    {
        return match ($this) {
            self::Analitica => 'Analitica',
            self::Sintetica => 'Sintetica',
            self::Completa => 'Completa',
        };
    }
}
