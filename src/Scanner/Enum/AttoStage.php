<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Enum;

/**
 * Fase della ricerca atto da compravenduto.
 */
enum AttoStage: string
{
    /** Elenco dei subalterni */
    case Listing = 'LISTING';
    /** Lettura delle visure storiche */
    case Visure = 'VISURE';
    /** Scarico dell'atto */
    case Notes = 'NOTES';
    /** Conclusa */
    case Done = 'DONE';

    /** Etichetta leggibile, in italiano. */
    public function label(): string
    {
        return match ($this) {
            self::Listing => 'Elenco dei subalterni',
            self::Visure => 'Lettura delle visure storiche',
            self::Notes => 'Scarico dell\'atto',
            self::Done => 'Conclusa',
        };
    }

    /** Stato finale: non cambia piu'. */
    public function isFinal(): bool
    {
        return in_array($this, [self::Done], true);
    }
}
