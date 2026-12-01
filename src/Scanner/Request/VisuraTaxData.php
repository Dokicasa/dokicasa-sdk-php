<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\Scanner\Enum\SubjectCatastoType;
use Dokicasa\Scanner\Enum\TipoVisura;
use Dokicasa\ScanType;

/**
 * Visura catastale per soggetto (codice fiscale o partita IVA) in PDF.
 *
 * POST /api/scanner/visura-tax-data
 *
 * Ricerca in piu' passi: il primo risultato propone delle scelte; si rilancia la stessa
 * richiesta con withSelectedValue() e il valore scelto.
 *
 * ```php
 * $result = $dk->scanner->run(new VisuraTaxData(provincia: 'RM', tipoVisura: TipoVisura::Analitica));
 * ```
 */
final class VisuraTaxData extends AbstractScanRequest
{
    protected ?string $provincia = null;

    protected ?TipoVisura $tipoVisura = null;

    protected ?string $taxCode = null;

    protected ?string $selectedValue = null;

    protected ?string $comune = null;

    protected ?bool $storica = null;

    protected ?string $situazioneAl = null;

    protected ?SubjectCatastoType $searchCatastoType = null;

    /**
     * @param string $provincia Sigla della provincia
     * @param TipoVisura|string $tipoVisura Tipo di visura
     * @param ?string $taxCode Codice fiscale o partita IVA
     * @param ?string $selectedValue In alternativa al codice fiscale: il value di una riga di search-fiscal-code o search-company
     * @param ?string $comune Comune
     * @param ?bool $storica Visura storica (non con COMPLETA)
     * @param ?string $situazioneAl Situazione a una data (AAAA-MM-GG, dal 1900 a oggi)
     * @param SubjectCatastoType|string|null $searchCatastoType Fabbricati, terreni o entrambi
     *
     * @throws InvalidRequestException
     */
    public function __construct(
        string $provincia,
        TipoVisura|string $tipoVisura,
        ?string $taxCode = null,
        ?string $selectedValue = null,
        ?string $comune = null,
        ?bool $storica = null,
        ?string $situazioneAl = null,
        SubjectCatastoType|string|null $searchCatastoType = null,
    ) {
        $this->provincia = $provincia;
        $this->tipoVisura = $this->toEnum(TipoVisura::class, 'tipo_visura', $tipoVisura);
        $this->taxCode = $taxCode;
        $this->selectedValue = $selectedValue;
        $this->comune = $comune;
        $this->storica = $storica;
        $this->situazioneAl = $situazioneAl;
        $this->searchCatastoType = $this->toEnum(SubjectCatastoType::class, 'search_catasto_type', $searchCatastoType);
        $this->validate();
    }

    public static function scanType(): ScanType
    {
        return ScanType::VisuraTaxData;
    }

    protected static function definition(): array
    {
        return [
            'provincia' => ['prop' => 'provincia', 'type' => 'string', 'required' => true, 'maxLength' => 2],
            'tipo_visura' => ['prop' => 'tipoVisura', 'type' => 'enum', 'required' => true, 'enum' => TipoVisura::class],
            'tax_code' => ['prop' => 'taxCode', 'type' => 'string', 'required' => 'without:selected_value'],
            'selected_value' => ['prop' => 'selectedValue', 'type' => 'string', 'required' => false, 'regex' => '^[0-9]+#', 'maxLength' => 255, 'hint' => 'Valore di una riga di search-fiscal-code / search-company (campo value)'],
            'comune' => ['prop' => 'comune', 'type' => 'string', 'required' => false],
            'storica' => ['prop' => 'storica', 'type' => 'boolean', 'required' => false],
            'situazione_al' => ['prop' => 'situazioneAl', 'type' => 'string', 'required' => false, 'regex' => '^[0-9]{4}-[0-9]{2}-[0-9]{2}$', 'hint' => 'Data AAAA-MM-GG'],
            'search_catasto_type' => ['prop' => 'searchCatastoType', 'type' => 'enum', 'required' => false, 'enum' => SubjectCatastoType::class],
        ];
    }

    /** Sigla della provincia */
    public function getProvincia(): ?string
    {
        return $this->provincia;
    }

    /** Tipo di visura */
    public function getTipoVisura(): ?TipoVisura
    {
        return $this->tipoVisura;
    }

    /** Codice fiscale o partita IVA */
    public function getTaxCode(): ?string
    {
        return $this->taxCode;
    }

    /** In alternativa al codice fiscale: il value di una riga di search-fiscal-code o search-company */
    public function getSelectedValue(): ?string
    {
        return $this->selectedValue;
    }

    /** Comune */
    public function getComune(): ?string
    {
        return $this->comune;
    }

    /** Visura storica (non con COMPLETA) */
    public function getStorica(): ?bool
    {
        return $this->storica;
    }

    /** Situazione a una data (AAAA-MM-GG, dal 1900 a oggi) */
    public function getSituazioneAl(): ?string
    {
        return $this->situazioneAl;
    }

    /** Fabbricati, terreni o entrambi */
    public function getSearchCatastoType(): ?SubjectCatastoType
    {
        return $this->searchCatastoType;
    }

    /**
     * Sigla della provincia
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
     * Tipo di visura
     *
     * @throws InvalidRequestException
     */
    public function withTipoVisura(TipoVisura|string|null $tipoVisura): static
    {
        $copy = clone $this;
        $copy->tipoVisura = $copy->toEnum(TipoVisura::class, 'tipo_visura', $tipoVisura);
        $copy->validate();

        return $copy;
    }

    /**
     * Codice fiscale o partita IVA
     *
     * @throws InvalidRequestException
     */
    public function withTaxCode(?string $taxCode): static
    {
        $copy = clone $this;
        $copy->taxCode = $taxCode;
        $copy->validate();

        return $copy;
    }

    /**
     * In alternativa al codice fiscale: il value di una riga di search-fiscal-code o search-company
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

    /**
     * Comune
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
     * Visura storica (non con COMPLETA)
     *
     * @throws InvalidRequestException
     */
    public function withStorica(?bool $storica): static
    {
        $copy = clone $this;
        $copy->storica = $storica;
        $copy->validate();

        return $copy;
    }

    /**
     * Situazione a una data (AAAA-MM-GG, dal 1900 a oggi)
     *
     * @throws InvalidRequestException
     */
    public function withSituazioneAl(?string $situazioneAl): static
    {
        $copy = clone $this;
        $copy->situazioneAl = $situazioneAl;
        $copy->validate();

        return $copy;
    }

    /**
     * Fabbricati, terreni o entrambi
     *
     * @throws InvalidRequestException
     */
    public function withSearchCatastoType(SubjectCatastoType|string|null $searchCatastoType): static
    {
        $copy = clone $this;
        $copy->searchCatastoType = $copy->toEnum(SubjectCatastoType::class, 'search_catasto_type', $searchCatastoType);
        $copy->validate();

        return $copy;
    }
}
