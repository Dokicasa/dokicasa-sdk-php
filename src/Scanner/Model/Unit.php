<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Unita' immobiliare (riga dei risultati).
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class Unit extends AbstractModel
{
    use Concerns\UnitHelpers;

    /** foglio */
    public function getFoglio(): ?string
    {
        return $this->str(['foglio']);
    }

    /** particella */
    public function getParticella(): ?string
    {
        return $this->str(['particella']);
    }

    /** subalterno */
    public function getSubalterno(): ?string
    {
        return $this->str(['subalterno']);
    }

    /** sezione */
    public function getSezione(): ?string
    {
        return $this->str(['sezione']);
    }

    /** sezione comune */
    public function getSezioneComune(): ?string
    {
        return $this->str(['sezione_comune']);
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

    /** codice belfiore */
    public function getCodiceBelfiore(): ?string
    {
        return $this->str(['codice_belfiore']);
    }

    /** indirizzo */
    public function getIndirizzo(): ?string
    {
        return $this->str(['indirizzo']);
    }

    /** numero civico */
    public function getNumeroCivico(): ?string
    {
        return $this->str(['numero_civico']);
    }

    /** scala */
    public function getScala(): ?string
    {
        return $this->str(['scala']);
    }

    /** piano */
    public function getPiano(): ?string
    {
        return $this->str(['piano']);
    }

    /** interno */
    public function getInterno(): ?string
    {
        return $this->str(['interno']);
    }

    /** F fabbricati, T terreni */
    public function getCatasto(): ?string
    {
        return $this->str(['catasto']);
    }

    /** zona cens */
    public function getZonaCens(): ?string
    {
        return $this->str(['zona_cens']);
    }

    /** Categoria catastale (es. A/2) */
    public function getCategoria(): ?string
    {
        return $this->str(['categoria']);
    }

    /** classe */
    public function getClasse(): ?string
    {
        return $this->str(['classe']);
    }

    /** consistenza */
    public function getConsistenza(): ?string
    {
        return $this->str(['consistenza']);
    }

    /** Rendita in euro (accetta anche 1239,50) */
    public function getRendita(): ?float
    {
        return $this->decimal(['rendita']);
    }

    /** "soppressa" se l'unita' non esiste piu' */
    public function getPartita(): ?string
    {
        return $this->str(['partita']);
    }

    /** qualita */
    public function getQualita(): ?string
    {
        return $this->str(['qualita']);
    }

    /** reddito dominicale */
    public function getRedditoDominicale(): ?float
    {
        return $this->decimal(['reddito_dominicale']);
    }

    /** reddito agrario */
    public function getRedditoAgrario(): ?float
    {
        return $this->decimal(['reddito_agrario']);
    }

    /**
     * Proprietari, se cercati (with_owners)
     *
     * @return list<UnitOwner>
     */
    public function getOwners(): array
    {
        return $this->listOfModels(['immobile.soggetti', 'intestatari'], UnitOwner::class);
    }
}
