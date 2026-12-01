<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Enum;

/**
 * Formato dell'elaborato planimetrico.
 */
enum FormatoElaborato: string
{
    /** A3 */
    case A3 = 'A3';
    /** A4 */
    case A4 = 'A4';

    /** Etichetta leggibile, in italiano. */
    public function label(): string
    {
        return match ($this) {
            self::A3 => 'A3',
            self::A4 => 'A4',
        };
    }
}
