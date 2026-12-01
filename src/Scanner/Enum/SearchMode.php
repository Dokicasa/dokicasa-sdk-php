<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Enum;

/**
 * Modalita' del censimento.
 */
enum SearchMode: string
{
    /** Proprietari degli immobili */
    case PropertyOwners = 'PROPERTY_OWNERS';
    /** Piu' vie in una ricerca */
    case MultiAddress = 'MULTI_ADDRESS';

    /** Etichetta leggibile, in italiano. */
    public function label(): string
    {
        return match ($this) {
            self::PropertyOwners => 'Proprietari degli immobili',
            self::MultiAddress => 'Piu\' vie in una ricerca',
        };
    }
}
