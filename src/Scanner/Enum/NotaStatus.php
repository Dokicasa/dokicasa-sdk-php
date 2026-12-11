<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Enum;

/**
 * Stato dello scarico della nota di un atto.
 */
enum NotaStatus: string
{
    /** Non richiesta (include_note false) */
    case NotRequested = 'NOT_REQUESTED';
    /** Saltata (atto gia' trovato) */
    case Skipped = 'SKIPPED';
    /** Dati insufficienti per la nota */
    case NotAvailable = 'NOT_AVAILABLE';
    /** In scarico */
    case Dispatched = 'DISPATCHED';
    /** Scaricata */
    case Done = 'DONE';
    /** Non scaricata */
    case Failed = 'FAILED';

    /** Etichetta leggibile, in italiano. */
    public function label(): string
    {
        return match ($this) {
            self::NotRequested => 'Non richiesta (include_note false)',
            self::Skipped => 'Saltata (atto gia\' trovato)',
            self::NotAvailable => 'Dati insufficienti per la nota',
            self::Dispatched => 'In scarico',
            self::Done => 'Scaricata',
            self::Failed => 'Non scaricata',
        };
    }
}
