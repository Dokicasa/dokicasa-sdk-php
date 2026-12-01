<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Model;

/**
 * Una scelta proposta da una ricerca in piu' passi.
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class Choice extends AbstractModel
{
    /** Da passare come selected_value al passo dopo, identico */
    public function getValue(): ?string
    {
        return $this->exactStr(['value']);
    }

    /** Testo da mostrare */
    public function getLabel(): ?string
    {
        return $this->str(['label']);
    }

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

    /** partita */
    public function getPartita(): ?string
    {
        return $this->str(['partita']);
    }

    /** sezione */
    public function getSezione(): ?string
    {
        return $this->str(['sezione']);
    }
}
