<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\Scanner\Enum\CatastoType;
use Dokicasa\ScanType;

/**
 * Ricerca per indirizzo (passo 1: vie trovate, passo 2: unita' della via).
 *
 * POST /api/scanner/list-addresses
 *
 * Ricerca in piu' passi: il primo risultato propone delle scelte; si rilancia la stessa
 * richiesta con withAddressValue() e il valore scelto.
 *
 * ```php
 * $result = $dk->scanner->run(new ListAddresses(indirizzo: 'Via del Corso', comune: 'Roma', provincia: 'RM'));
 * ```
 */
final class ListAddresses extends AbstractScanRequest
{
    protected ?string $indirizzo = null;

    protected ?string $comune = null;

    protected ?string $provincia = null;

    protected ?string $addressValue = null;

    protected ?string $numeroCivico = null;

    protected ?CatastoType $searchCatastoType = null;

    protected ?bool $withOwners = null;

    protected ?int $ownersMaxUnits = null;

    /**
     * @param string $indirizzo Via o piazza
     * @param string $comune Comune
     * @param string $provincia Sigla della provincia
     * @param ?string $addressValue Passo 2: la chiave della via scelta fra quelle del passo 1
     * @param ?string $numeroCivico Numero civico
     * @param CatastoType|string|null $searchCatastoType Fabbricati o terreni
     * @param ?bool $withOwners Cerca anche i proprietari di ogni unita' trovata (a pagamento, per unita')
     * @param ?int $ownersMaxUnits Numero massimo di unita' di cui cercare i proprietari: oltre, non parte nulla (TOO_MANY_UNITS)
     *
     * @throws InvalidRequestException
     */
    public function __construct(
        string $indirizzo,
        string $comune,
        string $provincia,
        ?string $addressValue = null,
        ?string $numeroCivico = null,
        CatastoType|string|null $searchCatastoType = null,
        ?bool $withOwners = null,
        ?int $ownersMaxUnits = null,
    ) {
        $this->indirizzo = $indirizzo;
        $this->comune = $comune;
        $this->provincia = $provincia;
        $this->addressValue = $addressValue;
        $this->numeroCivico = $numeroCivico;
        $this->searchCatastoType = $this->toEnum(CatastoType::class, 'search_catasto_type', $searchCatastoType);
        $this->withOwners = $withOwners;
        $this->ownersMaxUnits = $ownersMaxUnits;
        $this->validate();
    }

    public static function scanType(): ScanType
    {
        return ScanType::ListAddresses;
    }

    protected static function definition(): array
    {
        return [
            'indirizzo' => ['prop' => 'indirizzo', 'type' => 'string', 'required' => true],
            'comune' => ['prop' => 'comune', 'type' => 'string', 'required' => true],
            'provincia' => ['prop' => 'provincia', 'type' => 'string', 'required' => true, 'maxLength' => 2],
            'address_value' => ['prop' => 'addressValue', 'type' => 'string', 'required' => false],
            'numero_civico' => ['prop' => 'numeroCivico', 'type' => 'string', 'required' => false],
            'search_catasto_type' => ['prop' => 'searchCatastoType', 'type' => 'enum', 'required' => false, 'enum' => CatastoType::class],
            'with_owners' => ['prop' => 'withOwners', 'type' => 'boolean', 'required' => false],
            'owners_max_units' => ['prop' => 'ownersMaxUnits', 'type' => 'integer', 'required' => false, 'min' => 1, 'max' => 200],
        ];
    }

    /** Via o piazza */
    public function getIndirizzo(): ?string
    {
        return $this->indirizzo;
    }

    /** Comune */
    public function getComune(): ?string
    {
        return $this->comune;
    }

    /** Sigla della provincia */
    public function getProvincia(): ?string
    {
        return $this->provincia;
    }

    /** Passo 2: la chiave della via scelta fra quelle del passo 1 */
    public function getAddressValue(): ?string
    {
        return $this->addressValue;
    }

    /** Numero civico */
    public function getNumeroCivico(): ?string
    {
        return $this->numeroCivico;
    }

    /** Fabbricati o terreni */
    public function getSearchCatastoType(): ?CatastoType
    {
        return $this->searchCatastoType;
    }

    /** Cerca anche i proprietari di ogni unita' trovata (a pagamento, per unita') */
    public function getWithOwners(): ?bool
    {
        return $this->withOwners;
    }

    /** Numero massimo di unita' di cui cercare i proprietari: oltre, non parte nulla (TOO_MANY_UNITS) */
    public function getOwnersMaxUnits(): ?int
    {
        return $this->ownersMaxUnits;
    }

    /**
     * Via o piazza
     *
     * @throws InvalidRequestException
     */
    public function withIndirizzo(?string $indirizzo): static
    {
        $copy = clone $this;
        $copy->indirizzo = $indirizzo;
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
     * Passo 2: la chiave della via scelta fra quelle del passo 1
     *
     * @throws InvalidRequestException
     */
    public function withAddressValue(?string $addressValue): static
    {
        $copy = clone $this;
        $copy->addressValue = $addressValue;
        $copy->validate();

        return $copy;
    }

    /**
     * Numero civico
     *
     * @throws InvalidRequestException
     */
    public function withNumeroCivico(?string $numeroCivico): static
    {
        $copy = clone $this;
        $copy->numeroCivico = $numeroCivico;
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
     * Cerca anche i proprietari di ogni unita' trovata (a pagamento, per unita')
     *
     * @throws InvalidRequestException
     */
    public function withOwners(?bool $withOwners): static
    {
        $copy = clone $this;
        $copy->withOwners = $withOwners;
        $copy->validate();

        return $copy;
    }

    /**
     * Numero massimo di unita' di cui cercare i proprietari: oltre, non parte nulla (TOO_MANY_UNITS)
     *
     * @throws InvalidRequestException
     */
    public function withOwnersMaxUnits(?int $ownersMaxUnits): static
    {
        $copy = clone $this;
        $copy->ownersMaxUnits = $ownersMaxUnits;
        $copy->validate();

        return $copy;
    }
}
