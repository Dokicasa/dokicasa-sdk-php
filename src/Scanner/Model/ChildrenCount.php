<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Avanzamento delle ricerche figlie (censimenti).
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class ChildrenCount extends AbstractModel
{
    /** total */
    public function getTotal(): ?int
    {
        return $this->int(['total']);
    }

    /** success */
    public function getSuccess(): ?int
    {
        return $this->int(['success']);
    }

    /** error */
    public function getError(): ?int
    {
        return $this->int(['error']);
    }

    /** open */
    public function getOpen(): ?int
    {
        return $this->int(['open']);
    }
}
