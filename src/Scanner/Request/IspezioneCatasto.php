<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\ScanType;

/**
 * Ispezione ipotecaria su un immobile.
 *
 * POST /api/scanner/ispezione-catasto
 *
 * Ricerca in piu' passi: il primo risultato propone delle scelte; si rilancia la stessa
 * richiesta con withSelectedValue() e il valore scelto.
 *
 * ```php
 * $result = $dk->scanner->run(new IspezioneCatasto(comune: 'Roma', provincia: 'RM', foglio: '123', particella: '45'));
 * ```
 */
final class IspezioneCatasto extends AbstractScanRequest
{
    protected ?string $comune = null;

    protected ?string $provincia = null;

    protected ?string $foglio = null;

    protected ?string $particella = null;

    protected ?string $subalterno = null;

    protected ?bool $enableMultiStep = null;

    protected ?string $selectedValue = null;

    /**
     * @param string $comune Comune: nome, codice ISTAT o codice catastale (es. H501)
     * @param string $provincia Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare)
     * @param string $foglio Foglio
     * @param string $particella Particella
     * @param ?string $subalterno Subalterno
     * @param ?bool $enableMultiStep Se la particella e' cambiata, chiede di scegliere invece di fallire (needs_selection)
     * @param ?string $selectedValue Passo 2: il valore scelto fra quelli proposti
     *
     * @throws InvalidRequestException
     */
    public function __construct(
        string $comune,
        string $provincia,
        string $foglio,
        string $particella,
        ?string $subalterno = null,
        ?bool $enableMultiStep = null,
        ?string $selectedValue = null,
    ) {
        $this->comune = $comune;
        $this->provincia = $provincia;
        $this->foglio = $foglio;
        $this->particella = $particella;
        $this->subalterno = $subalterno;
        $this->enableMultiStep = $enableMultiStep;
        $this->selectedValue = $selectedValue;
        $this->validate();
    }

    public static function scanType(): ScanType
    {
        return ScanType::IspezioneCatasto;
    }

    protected static function definition(): array
    {
        return [
            'comune' => ['prop' => 'comune', 'type' => 'string', 'required' => 'sdk'],
            'provincia' => ['prop' => 'provincia', 'type' => 'string', 'required' => 'sdk', 'maxLength' => 2],
            'foglio' => ['prop' => 'foglio', 'type' => 'string', 'required' => true, 'regex' => '^[A-Za-z0-9]{1,4}$', 'hint' => 'Foglio: da 1 a 4 caratteri, lettere o cifre'],
            'particella' => ['prop' => 'particella', 'type' => 'string', 'required' => true, 'regex' => '^[0-9]{1,5}(/[0-9A-Za-z]{1,4})?$', 'hint' => 'Particella: da 1 a 5 cifre, eventualmente /denominatore'],
            'subalterno' => ['prop' => 'subalterno', 'type' => 'string', 'required' => false, 'regex' => '^(?!0+$)[0-9]{1,4}$', 'hint' => 'Subalterno: da 1 a 4 cifre, diverso da 0'],
            'enable_multi_step' => ['prop' => 'enableMultiStep', 'type' => 'boolean', 'required' => false],
            'selected_value' => ['prop' => 'selectedValue', 'type' => 'string', 'required' => false],
        ];
    }

    /** Comune: nome, codice ISTAT o codice catastale (es. H501) */
    public function getComune(): ?string
    {
        return $this->comune;
    }

    /** Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare) */
    public function getProvincia(): ?string
    {
        return $this->provincia;
    }

    /** Foglio */
    public function getFoglio(): ?string
    {
        return $this->foglio;
    }

    /** Particella */
    public function getParticella(): ?string
    {
        return $this->particella;
    }

    /** Subalterno */
    public function getSubalterno(): ?string
    {
        return $this->subalterno;
    }

    /** Se la particella e' cambiata, chiede di scegliere invece di fallire (needs_selection) */
    public function getEnableMultiStep(): ?bool
    {
        return $this->enableMultiStep;
    }

    /** Passo 2: il valore scelto fra quelli proposti */
    public function getSelectedValue(): ?string
    {
        return $this->selectedValue;
    }

    /**
     * Comune: nome, codice ISTAT o codice catastale (es. H501)
     *
     * @throws InvalidRequestException
     */
    public function withComune(?string $comune): static
    {
        $copy = clone $this;
        $copy->comune = $comune;
        $copy->validate();

        return $copy;
    }

    /**
     * Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare)
     *
     * @throws InvalidRequestException
     */
    public function withProvincia(?string $provincia): static
    {
        $copy = clone $this;
        $copy->provincia = $provincia;
        $copy->validate();

        return $copy;
    }

    /**
     * Foglio
     *
     * @throws InvalidRequestException
     */
    public function withFoglio(?string $foglio): static
    {
        $copy = clone $this;
        $copy->foglio = $foglio;
        $copy->validate();

        return $copy;
    }

    /**
     * Particella
     *
     * @throws InvalidRequestException
     */
    public function withParticella(?string $particella): static
    {
        $copy = clone $this;
        $copy->particella = $particella;
        $copy->validate();

        return $copy;
    }

    /**
     * Subalterno
     *
     * @throws InvalidRequestException
     */
    public function withSubalterno(?string $subalterno): static
    {
        $copy = clone $this;
        $copy->subalterno = $subalterno;
        $copy->validate();

        return $copy;
    }

    /**
     * Se la particella e' cambiata, chiede di scegliere invece di fallire (needs_selection)
     *
     * @throws InvalidRequestException
     */
    public function withEnableMultiStep(?bool $enableMultiStep): static
    {
        $copy = clone $this;
        $copy->enableMultiStep = $enableMultiStep;
        $copy->validate();

        return $copy;
    }

    /**
     * Passo 2: il valore scelto fra quelli proposti
     *
     * @throws InvalidRequestException
     */
    public function withSelectedValue(?string $selectedValue): static
    {
        $copy = clone $this;
        $copy->selectedValue = $selectedValue;
        $copy->validate();

        return $copy;
    }
}
