<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Risultato di atto-compravenduto: avanzamento mentre gira, poi l'atto trovato.
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class AttoCompravendutoResult extends AbstractModel
{
    use Concerns\AttoCompravendutoHelpers;

    /** stage */
    public function getStage(): ?\Dokicasa\Scanner\Enum\AttoStage
    {
        return $this->enum(['stage'], \Dokicasa\Scanner\Enum\AttoStage::class);
    }

    /** true se nel mese c'e' un atto; null finche' la ricerca gira */
    public function getFound(): ?bool
    {
        return $this->bool(['found']);
    }

    /** message */
    public function getMessage(): ?string
    {
        return $this->str(['message']);
    }

    /** Con status ERROR: NO_UNITS, TOO_MANY_UNITS, LISTING_FAILED, VISURE_FAILED, NOTA_FAILED, TIMEOUT */
    public function getError(): ?string
    {
        return $this->str(['error']);
    }

    /** units total */
    public function getUnitsTotal(): int
    {
        return $this->int(['units_total']) ?? 0;
    }

    /** units checked */
    public function getUnitsChecked(): int
    {
        return $this->int(['units_checked']) ?? 0;
    }

    /**
     * Subalterno -> stato della sua visura
     *
     * @return array<array-key, AttoUnit> chiave come nel JSON (le chiavi numeriche, es. '1', in PHP diventano int)
     */
    public function getUnits(): array
    {
        return $this->mapOfModels(['units'], AttoUnit::class);
    }

    /**
     * Dati della vendita usati per l'ordine dei subalterni
     *
     * @return list<string>
     */
    public function getRankedBy(): array
    {
        return $this->stringList(['ranked_by']);
    }

    /**
     * Atti del mese (chiave registro/anno), le compravendite per prime
     *
     * @return array<array-key, Atto> chiave come nel JSON (le chiavi numeriche, es. '1', in PHP diventano int)
     */
    public function getAtti(): array
    {
        return $this->mapOfModels(['atti'], Atto::class);
    }

    /** URL dell'atto (nota di trascrizione), da scaricare con l'API key */
    public function getPdfPath(): ?string
    {
        return $this->str(['pdf_path']);
    }

    /** request id */
    public function getRequestId(): ?string
    {
        return $this->str(['request_id']);
    }

    /** is nota negativa */
    public function getIsNotaNegativa(): bool
    {
        return $this->bool(['is_nota_negativa']) ?? false;
    }
}
