<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Enum;

/**
 * Cosa chiedere dell'elaborato planimetrico.
 */
enum ElaboratoTipoRichiesta: string
{
    /** Elenco subalterni */
    case ElencoSubalterni = 'ELENCO_SUBALTERNI';
    /** Elaborato planimetrico */
    case ElaboratoPlanimetrico = 'ELABORATO_PLANIMETRICO';

    /** Etichetta leggibile, in italiano. */
    public function label(): string
    {
        return match ($this) {
            self::ElencoSubalterni => 'Elenco subalterni',
            self::ElaboratoPlanimetrico => 'Elaborato planimetrico',
        };
    }
}
