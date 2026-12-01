<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Intestatario di un immobile.
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class Owner extends AbstractModel
{
    /** Nome e cognome o ragione sociale */
    public function getNomeCognome(): ?string
    {
        return $this->str(['nome_cognome']);
    }

    /** codice fiscale */
    public function getCodiceFiscale(): ?string
    {
        return $this->str(['codice_fiscale']);
    }

    /** Quota di possesso (es. 1/2) */
    public function getQuota(): ?string
    {
        return $this->str(['quota']);
    }

    /** Diritto (es. Proprieta') */
    public function getTitolarita(): ?string
    {
        return $this->str(['titolarita']);
    }

    /** data nascita */
    public function getDataNascita(): ?string
    {
        return $this->str(['data_nascita']);
    }

    /** luogo nascita */
    public function getLuogoNascita(): ?string
    {
        return $this->str(['luogo_nascita']);
    }

    /** comune */
    public function getComune(): ?string
    {
        return $this->str(['comune']);
    }

    /** provincia */
    public function getProvincia(): ?string
    {
        return $this->str(['provincia']);
    }
}
