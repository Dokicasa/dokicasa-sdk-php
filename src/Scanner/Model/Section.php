<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Sezione del comune.
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class Section extends AbstractModel
{
    /** sezione */
    public function getSezione(): ?string
    {
        return $this->str(['sezione']);
    }

    /** descrizione */
    public function getDescrizione(): ?string
    {
        return $this->str(['descrizione']);
    }

    /** trovata */
    public function getTrovata(): ?bool
    {
        return $this->bool(['trovata']);
    }
}
