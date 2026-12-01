<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Enum;

/**
 * Mappa attuale o storica.
 */
enum MappaTipoRichiesta: string
{
    /** Attuale */
    case Attualita = 'ATTUALITA';
    /** Storica */
    case Storica = 'STORICA';

    /** Etichetta leggibile, in italiano. */
    public function label(): string
    {
        return match ($this) {
            self::Attualita => 'Attuale',
            self::Storica => 'Storica',
        };
    }
}
