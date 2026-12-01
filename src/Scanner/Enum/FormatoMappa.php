<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Enum;

/**
 * Formato della mappa (A4 non ammesso con il foglio intero).
 */
enum FormatoMappa: string
{
    /** A3 */
    case A3 = 'A3';
    /** A4 */
    case A4 = 'A4';
    /** Scala originaria */
    case ScalaOriginaria = 'SCALA_ORIGINARIA';

    /** Etichetta leggibile, in italiano. */
    public function label(): string
    {
        return match ($this) {
            self::A3 => 'A3',
            self::A4 => 'A4',
            self::ScalaOriginaria => 'Scala originaria',
        };
    }
}
