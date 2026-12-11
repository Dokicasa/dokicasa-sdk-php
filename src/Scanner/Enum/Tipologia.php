<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Enum;

/**
 * Tipologia dell'immobile venduto (in alternativa alla categoria catastale).
 */
enum Tipologia: string
{
    /** Appartamento */
    case Appartamento = 'appartamento';
    /** Villa */
    case Villa = 'villa';
    /** Ufficio */
    case Ufficio = 'ufficio';
    /** Negozio */
    case Negozio = 'negozio';
    /** Magazzino */
    case Magazzino = 'magazzino';
    /** Cantina */
    case Cantina = 'cantina';
    /** Laboratorio */
    case Laboratorio = 'laboratorio';
    /** Box */
    case Box = 'box';
    /** Posto auto */
    case PostoAuto = 'posto_auto';
    /** Tettoia */
    case Tettoia = 'tettoia';
    /** Capannone */
    case Capannone = 'capannone';

    /** Etichetta leggibile, in italiano. */
    public function label(): string
    {
        return match ($this) {
            self::Appartamento => 'Appartamento',
            self::Villa => 'Villa',
            self::Ufficio => 'Ufficio',
            self::Negozio => 'Negozio',
            self::Magazzino => 'Magazzino',
            self::Cantina => 'Cantina',
            self::Laboratorio => 'Laboratorio',
            self::Box => 'Box',
            self::PostoAuto => 'Posto auto',
            self::Tettoia => 'Tettoia',
            self::Capannone => 'Capannone',
        };
    }
}
