<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Risposta al lancio di una ricerca.
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class ScanCreated extends AbstractModel
{
    /** status */
    public function getStatus(): ?\Dokicasa\ScannerRequestStatus
    {
        return $this->enum(['status'], \Dokicasa\ScannerRequestStatus::class);
    }

    /** scanner request id */
    public function getId(): ?int
    {
        return $this->int(['scanner_request_id']);
    }

    /** type */
    public function getType(): ?string
    {
        return $this->str(['type']);
    }

    /** polling url */
    public function getPollingUrl(): ?string
    {
        return $this->str(['polling_url']);
    }

    /** reused */
    public function getReused(): bool
    {
        return $this->bool(['reused']) ?? false;
    }

    /** reused at */
    public function getReusedAt(): ?\DateTimeImmutable
    {
        return $this->dateTime(['reused_at']);
    }

    /** response */
    public function getResponse(): mixed
    {
        return $this->first(['response']);
    }
}
