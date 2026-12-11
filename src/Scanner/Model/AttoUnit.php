<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Un subalterno letto dalla ricerca atto da compravenduto.
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class AttoUnit extends AbstractModel
{
    /** status */
    public function getStatus(): ?\Dokicasa\Scanner\Enum\AttoUnitStatus
    {
        return $this->enum(['status'], \Dokicasa\Scanner\Enum\AttoUnitStatus::class);
    }

    /** Ricerca della visura storica */
    public function getScannerRequestId(): ?int
    {
        return $this->int(['scanner_request_id']);
    }

    /** Somiglianza ai dati della vendita (con i dati facoltativi) */
    public function getScore(): ?float
    {
        return $this->decimal(['score']);
    }

    /**
     * Dati della vendita che corrispondono
     *
     * @return list<string>
     */
    public function getMatched(): array
    {
        return $this->stringList(['matched']);
    }

    /**
     * Atti letti nella visura storica
     *
     * @return list<Atto>
     */
    public function getAtti(): array
    {
        return $this->listOfModels(['atti'], Atto::class);
    }

    /** error */
    public function getError(): ?string
    {
        return $this->str(['error']);
    }
}
