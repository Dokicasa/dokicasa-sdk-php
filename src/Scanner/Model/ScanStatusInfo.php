<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Stato di una ricerca (GET /api/scanner-request/{id}/status).
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class ScanStatusInfo extends AbstractModel
{
    /** id */
    public function getId(): ?int
    {
        return $this->int(['id']);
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

    /** children */
    public function getChildren(): ?ChildrenCount
    {
        return $this->model(['children'], ChildrenCount::class);
    }
}
