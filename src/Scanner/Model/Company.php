<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Azienda trovata.
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class Company extends AbstractModel
{
    /** denominazione */
    public function getDenominazione(): ?string
    {
        return $this->str(['denominazione']);
    }

    /** sede */
    public function getSede(): ?string
    {
        return $this->str(['sede']);
    }

    /** codice fiscale */
    public function getCodiceFiscale(): ?string
    {
        return $this->str(['codice_fiscale']);
    }

    /** Da passare come selected_value a visura-tax-data, identico */
    public function getValue(): ?string
    {
        return $this->exactStr(['value']);
    }
}
