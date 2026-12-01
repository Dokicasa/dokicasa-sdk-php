<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Risultato di mappa-sezioni.
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class SectionsResult extends AbstractModel
{
    /** has sezioni */
    public function getHasSezioni(): ?bool
    {
        return $this->bool(['has_sezioni']);
    }

    /** trovata */
    public function getTrovata(): ?bool
    {
        return $this->bool(['trovata']);
    }

    /**
     * sezioni
     *
     * @return list<Section>
     */
    public function getSezioni(): array
    {
        return $this->listOfModels(['sezioni'], Section::class);
    }
}
