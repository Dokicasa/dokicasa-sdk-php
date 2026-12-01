<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Risultato delle ricerche di unita' immobiliari: le unita' si leggono con units()/results().
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class UnitsResult extends AbstractModel
{
    /** has soppressi */
    public function getHasSoppressi(): ?bool
    {
        return $this->bool(['has_soppressi']);
    }

    /**
     * Passo 1 di list-addresses: chiave (address_value) -> via
     *
     * @return array<string, string>
     */
    public function getAddresses(): array
    {
        return $this->stringMap(['addresses']);
    }

    /** needs selection */
    public function getNeedsSelection(): bool
    {
        return $this->bool(['needs_selection']) ?? false;
    }

    /**
     * Passo 1 di immobili-by-name: le persone fra cui scegliere
     *
     * @return list<Person>
     */
    public function getOmonimi(): array
    {
        return $this->listOfModels(['omonimi'], Person::class);
    }
}
