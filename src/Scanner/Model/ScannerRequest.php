<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Una ricerca (GET /api/scanner-request/{id}).
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class ScannerRequest extends AbstractModel
{
    use Concerns\ScannerRequestResults;

    /** id */
    public function getId(): ?int
    {
        return $this->int(['id']);
    }

    /** type */
    public function getType(): ?string
    {
        return $this->str(['type']);
    }

    /** status */
    public function getStatus(): ?\Dokicasa\ScannerRequestStatus
    {
        return $this->enum(['status'], \Dokicasa\ScannerRequestStatus::class);
    }

    /** percentage */
    public function getPercentage(): ?float
    {
        return $this->decimal(['percentage']);
    }

    /** Motivo tecnico di un errore (es. TIMEOUT, SISTER_PROBLEM) */
    public function getDetails(): ?string
    {
        return $this->str(['details']);
    }

    /** params */
    public function getParams(): mixed
    {
        return $this->first(['params']);
    }

    /** Risultato grezzo: usare i metodi tipizzati per famiglia */
    public function getResult(): mixed
    {
        return $this->first(['result']);
    }

    /** is esito negativo */
    public function getIsEsitoNegativo(): ?bool
    {
        return $this->bool(['is_esito_negativo']);
    }

    /** scanner request parent id */
    public function getScannerRequestParentId(): ?int
    {
        return $this->int(['scanner_request_parent_id']);
    }

    /** created at */
    public function getCreatedAt(): ?\DateTimeImmutable
    {
        return $this->dateTime(['created_at']);
    }

    /** started at */
    public function getStartedAt(): ?\DateTimeImmutable
    {
        return $this->dateTime(['started_at']);
    }

    /** finished at */
    public function getFinishedAt(): ?\DateTimeImmutable
    {
        return $this->dateTime(['finished_at']);
    }

    /** owners lookup */
    public function getOwnersLookup(): ?\Dokicasa\OwnersLookup
    {
        return \Dokicasa\OwnersLookup::from($this->raw());
    }
}
