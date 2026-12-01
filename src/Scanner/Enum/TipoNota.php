<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Enum;

/**
 * Tipo di nota.
 */
enum TipoNota: string
{
    /** Trascrizioni */
    case Trascrizioni = 'TRASCRIZIONI';
    /** Iscrizioni */
    case Iscrizioni = 'ISCRIZIONI';
    /** Annotazioni */
    case Annotazioni = 'ANNOTAZIONI';
    /** Privilegi agrari */
    case PrivilegiAgrari = 'PRIVILEGI_AGRARI';
    /** Privilegi speciali */
    case PrivilegiSpeciali = 'PRIVILEGI_SPECIALI';
    /** Privilegi minerari */
    case PrivilegiMinerari = 'PRIVILEGI_MINERARI';

    /** Etichetta leggibile, in italiano. */
    public function label(): string
    {
        return match ($this) {
            self::Trascrizioni => 'Trascrizioni',
            self::Iscrizioni => 'Iscrizioni',
            self::Annotazioni => 'Annotazioni',
            self::PrivilegiAgrari => 'Privilegi agrari',
            self::PrivilegiSpeciali => 'Privilegi speciali',
            self::PrivilegiMinerari => 'Privilegi minerari',
        };
    }
}
