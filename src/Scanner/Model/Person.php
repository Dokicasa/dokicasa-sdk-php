<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Persona trovata.
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class Person extends AbstractModel
{
    /** nome */
    public function getNome(): ?string
    {
        return $this->str(['nome']);
    }

    /** cognome */
    public function getCognome(): ?string
    {
        return $this->str(['cognome']);
    }

    /** codice fiscale */
    public function getCodiceFiscale(): ?string
    {
        return $this->str(['codice_fiscale']);
    }

    /** data nascita */
    public function getDataNascita(): ?string
    {
        return $this->str(['data_nascita', 'data_di_nascita']);
    }

    /** luogo nascita */
    public function getLuogoNascita(): ?string
    {
        return $this->str(['luogo_nascita', 'luogo_di_nascita']);
    }

    /** sesso */
    public function getSesso(): ?string
    {
        return $this->str(['sesso']);
    }

    /** Da passare come selected_value al passo dopo, identico (anche con gli spazi) */
    public function getValue(): ?string
    {
        return $this->exactStr(['value']);
    }
}
