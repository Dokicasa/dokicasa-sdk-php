<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\Scanner\Enum\CatastoType;
use Dokicasa\Scanner\Enum\TipoNota;
use Dokicasa\ScanType;

/**
 * Nota di trascrizione o iscrizione su un immobile.
 *
 * POST /api/scanner/nota-catasto
 *
 * Ricerca in piu' passi: il primo risultato propone delle scelte; si rilancia la stessa
 * richiesta con withSelectedValue() e il valore scelto.
 *
 * ```php
 * $result = $dk->scanner->run(new NotaCatasto(comune: 'Roma', provincia: 'RM', foglio: '123', particella: '45', numeroRegistroParticolare: '1234', annoRegistro: '2020', tipoNota: TipoNota::Trascrizioni, searchCatastoType: CatastoType::Fabbricati));
 * ```
 */
final class NotaCatasto extends AbstractScanRequest
{
    protected ?string $comune = null;

    protected ?string $provincia = null;

    protected ?string $foglio = null;

    protected ?string $particella = null;

    protected ?string $numeroRegistroParticolare = null;

    protected ?string $annoRegistro = null;

    protected ?TipoNota $tipoNota = null;

    protected ?CatastoType $searchCatastoType = null;

    protected ?string $subalterno = null;

    protected ?bool $enableMultiStep = null;

    protected ?string $selectedValue = null;

    /**
     * @param string $comune Comune: nome, codice ISTAT o codice catastale (es. H501)
     * @param string $provincia Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare)
     * @param string $foglio Foglio
     * @param string $particella Particella
     * @param string $numeroRegistroParticolare Numero di registro particolare
     * @param string $annoRegistro Anno di registro
     * @param TipoNota|string $tipoNota Tipo di nota
     * @param CatastoType|string $searchCatastoType Fabbricati o terreni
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
        string $numeroRegistroParticolare,
        string $annoRegistro,
        TipoNota|string $tipoNota,
        CatastoType|string $searchCatastoType,
        ?string $subalterno = null,
        ?bool $enableMultiStep = null,
        ?string $selectedValue = null,
    ) {
        $this->comune = $comune;
        $this->provincia = $provincia;
        $this->foglio = $foglio;
        $this->particella = $particella;
        $this->numeroRegistroParticolare = $numeroRegistroParticolare;
        $this->annoRegistro = $annoRegistro;
        $this->tipoNota = $this->toEnum(TipoNota::class, 'tipo_nota', $tipoNota);
        $this->searchCatastoType = $this->toEnum(CatastoType::class, 'search_catasto_type', $searchCatastoType);
        $this->subalterno = $subalterno;
        $this->enableMultiStep = $enableMultiStep;
        $this->selectedValue = $selectedValue;
        $this->validate();
    }

    public static function scanType(): ScanType
    {
        return ScanType::NotaCatasto;
    }

    protected static function definition(): array
    {
        return [
            'comune' => ['prop' => 'comune', 'type' => 'string', 'required' => true],
            'provincia' => ['prop' => 'provincia', 'type' => 'string', 'required' => true, 'maxLength' => 2],
            'foglio' => ['prop' => 'foglio', 'type' => 'string', 'required' => true, 'regex' => '^[A-Za-z0-9]{1,4}$', 'hint' => 'Foglio: da 1 a 4 caratteri, lettere o cifre'],
            'particella' => ['prop' => 'particella', 'type' => 'string', 'required' => true, 'regex' => '^[0-9]{1,5}(/[0-9A-Za-z]{1,4})?$', 'hint' => 'Particella: da 1 a 5 cifre, eventualmente /denominatore'],
            'numero_registro_particolare' => ['prop' => 'numeroRegistroParticolare', 'type' => 'string', 'required' => true, 'regex' => '^[0-9]+$', 'hint' => 'Numero di registro particolare: solo cifre'],
            'anno_registro' => ['prop' => 'annoRegistro', 'type' => 'string', 'required' => true, 'regex' => '^[0-9]{4}$', 'hint' => 'Anno di 4 cifre'],
            'tipo_nota' => ['prop' => 'tipoNota', 'type' => 'enum', 'required' => true, 'enum' => TipoNota::class],
            'search_catasto_type' => ['prop' => 'searchCatastoType', 'type' => 'enum', 'required' => true, 'enum' => CatastoType::class],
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

    /** Numero di registro particolare */
    public function getNumeroRegistroParticolare(): ?string
    {
        return $this->numeroRegistroParticolare;
    }

    /** Anno di registro */
    public function getAnnoRegistro(): ?string
    {
        return $this->annoRegistro;
    }

    /** Tipo di nota */
    public function getTipoNota(): ?TipoNota
    {
        return $this->tipoNota;
    }

    /** Fabbricati o terreni */
    public function getSearchCatastoType(): ?CatastoType
    {
        return $this->searchCatastoType;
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
     * Numero di registro particolare
     *
     * @throws InvalidRequestException
     */
    public function withNumeroRegistroParticolare(?string $numeroRegistroParticolare): static
    {
        $copy = clone $this;
        $copy->numeroRegistroParticolare = $numeroRegistroParticolare;
        $copy->validate();

        return $copy;
    }

    /**
     * Anno di registro
     *
     * @throws InvalidRequestException
     */
    public function withAnnoRegistro(?string $annoRegistro): static
    {
        $copy = clone $this;
        $copy->annoRegistro = $annoRegistro;
        $copy->validate();

        return $copy;
    }

    /**
     * Tipo di nota
     *
     * @throws InvalidRequestException
     */
    public function withTipoNota(TipoNota|string|null $tipoNota): static
    {
        $copy = clone $this;
        $copy->tipoNota = $copy->toEnum(TipoNota::class, 'tipo_nota', $tipoNota);
        $copy->validate();

        return $copy;
    }

    /**
     * Fabbricati o terreni
     *
     * @throws InvalidRequestException
     */
    public function withSearchCatastoType(CatastoType|string|null $searchCatastoType): static
    {
        $copy = clone $this;
        $copy->searchCatastoType = $copy->toEnum(CatastoType::class, 'search_catasto_type', $searchCatastoType);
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
