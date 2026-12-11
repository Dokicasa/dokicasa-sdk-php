<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Un atto letto in visura storica.
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class Atto extends AbstractModel
{
    /** key */
    public function getKey(): ?string
    {
        return $this->str(['key']);
    }

    /** Data dell'atto (GG/MM/AAAA) */
    public function getDate(): ?string
    {
        return $this->str(['date']);
    }

    /** month */
    public function getMonth(): ?int
    {
        return $this->int(['month']);
    }

    /** year */
    public function getYear(): ?int
    {
        return $this->int(['year']);
    }

    /** notary */
    public function getNotary(): ?string
    {
        return $this->str(['notary']);
    }

    /** notary seat */
    public function getNotarySeat(): ?string
    {
        return $this->str(['notary_seat']);
    }

    /** repertorio */
    public function getRepertorio(): ?string
    {
        return $this->str(['repertorio']);
    }

    /** Es. COMPRAVENDITA */
    public function getDescription(): ?string
    {
        return $this->str(['description']);
    }

    /** is sale */
    public function getIsSale(): bool
    {
        return $this->bool(['is_sale']) ?? false;
    }

    /** registro particolare */
    public function getRegistroParticolare(): ?string
    {
        return $this->str(['registro_particolare']);
    }

    /** anno registro */
    public function getAnnoRegistro(): ?string
    {
        return $this->str(['anno_registro']);
    }

    /** conservatoria */
    public function getConservatoria(): ?string
    {
        return $this->str(['conservatoria']);
    }

    /** Data di registrazione (GG/MM/AAAA) */
    public function getRecordedAt(): ?string
    {
        return $this->str(['recorded_at']);
    }

    /** deed_date o recorded_date */
    public function getMatchedOn(): ?string
    {
        return $this->str(['matched_on']);
    }

    /**
     * subalterni
     *
     * @return list<string>
     */
    public function getSubalterni(): array
    {
        return $this->stringList(['subalterni']);
    }

    /** visura request id */
    public function getVisuraRequestId(): ?int
    {
        return $this->int(['visura_request_id']);
    }

    /** nota request id */
    public function getNotaRequestId(): ?int
    {
        return $this->int(['nota_request_id']);
    }

    /** nota status */
    public function getNotaStatus(): ?\Dokicasa\Scanner\Enum\NotaStatus
    {
        return $this->enum(['nota_status'], \Dokicasa\Scanner\Enum\NotaStatus::class);
    }

    /** pdf path */
    public function getPdfPath(): ?string
    {
        return $this->str(['pdf_path']);
    }
}
