<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Enum;

/**
 * Stato della visura di un subalterno.
 */
enum AttoUnitStatus: string
{
    /** Da leggere */
    case Pending = 'PENDING';
    /** In lettura */
    case Dispatched = 'DISPATCHED';
    /** Letta */
    case Done = 'DONE';
    /** Non scaricata */
    case Failed = 'FAILED';
    /** Non leggibile */
    case Unreadable = 'UNREADABLE';

    /** Etichetta leggibile, in italiano. */
    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Da leggere',
            self::Dispatched => 'In lettura',
            self::Done => 'Letta',
            self::Failed => 'Non scaricata',
            self::Unreadable => 'Non leggibile',
        };
    }

    /** Stato finale: non cambia piu'. */
    public function isFinal(): bool
    {
        return in_array($this, [self::Done, self::Failed, self::Unreadable], true);
    }
}
