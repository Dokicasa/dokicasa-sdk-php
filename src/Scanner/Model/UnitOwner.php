<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Proprietario di un'unita' (with_owners).
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class UnitOwner extends AbstractModel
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

    /** denominazione */
    public function getDenominazione(): ?string
    {
        return $this->str(['denominazione']);
    }

    /** Nome e cognome o ragione sociale (in /results arriva come denominazione) */
    public function getNomeCognome(): ?string
    {
        return $this->str(['nome_cognome', 'denominazione']);
    }

    /** codice fiscale */
    public function getCodiceFiscale(): ?string
    {
        return $this->str(['codice_fiscale']);
    }

    /** partita iva */
    public function getPartitaIva(): ?string
    {
        return $this->str(['partita_iva']);
    }

    /** quota */
    public function getQuota(): ?string
    {
        return $this->str(['pivot.quota', 'quota']);
    }

    /** titolarita */
    public function getTitolarita(): ?string
    {
        return $this->str(['pivot.titolarita', 'titolarita']);
    }
}
