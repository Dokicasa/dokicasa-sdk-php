<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Risultato dei documenti PDF (visure, ispezioni, note, mappe, elaborati).
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class PdfResult extends AbstractModel
{
    /** request id */
    public function getRequestId(): ?string
    {
        return $this->str(['request_id']);
    }

    /** URL del PDF (da scaricare con l'API key) */
    public function getPdfPath(): ?string
    {
        return $this->str(['pdf_path']);
    }

    /** Esito negativo: nessuna formalita' trovata */
    public function getIsNotaNegativa(): bool
    {
        return $this->bool(['is_nota_negativa']) ?? false;
    }

    /** is empty */
    public function getIsEmpty(): bool
    {
        return $this->bool(['is_empty']) ?? false;
    }

    /** needs selection */
    public function getNeedsSelection(): bool
    {
        return $this->bool(['needs_selection']) ?? false;
    }
}
