<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Enum;

/**
 * Catasto da interrogare per un soggetto.
 */
enum SubjectCatastoType: string
{
    /** Entrambi */
    case Entrambi = 'E';
    /** Fabbricati */
    case Fabbricati = 'F';
    /** Terreni */
    case Terreni = 'T';

    /** Etichetta leggibile, in italiano. */
    public function label(): string
    {
        return match ($this) {
            self::Entrambi => 'Entrambi',
            self::Fabbricati => 'Fabbricati',
            self::Terreni => 'Terreni',
        };
    }
}
