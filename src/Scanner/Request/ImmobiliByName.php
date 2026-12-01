<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\Scanner\Enum\SubjectCatastoType;
use Dokicasa\ScanType;

/**
 * Immobili di una persona da nome e cognome (passo 1: scelta dell'omonimo).
 *
 * POST /api/scanner/immobili-by-name
 *
 * Ricerca in piu' passi: il primo risultato propone delle scelte; si rilancia la stessa
 * richiesta con withSelectedValue() e il valore scelto.
 *
 * ```php
 * $result = $dk->scanner->run(new ImmobiliByName(firstName: 'Mario', lastName: 'Rossi'));
 * ```
 */
final class ImmobiliByName extends AbstractScanRequest
{
    protected ?string $firstName = null;

    protected ?string $lastName = null;

    protected ?string $selectedValue = null;

    protected ?SubjectCatastoType $searchCatastoType = null;

    /**
     * @param string $firstName Nome
     * @param string $lastName Cognome
     * @param ?string $selectedValue Passo 2: il value dell'omonimo scelto
     * @param SubjectCatastoType|string|null $searchCatastoType Fabbricati, terreni o entrambi
     *
     * @throws InvalidRequestException
     */
    public function __construct(
        string $firstName,
        string $lastName,
        ?string $selectedValue = null,
        SubjectCatastoType|string|null $searchCatastoType = null,
    ) {
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->selectedValue = $selectedValue;
        $this->searchCatastoType = $this->toEnum(SubjectCatastoType::class, 'search_catasto_type', $searchCatastoType);
        $this->validate();
    }

    public static function scanType(): ScanType
    {
        return ScanType::ImmobiliByName;
    }

    protected static function definition(): array
    {
        return [
            'first_name' => ['prop' => 'firstName', 'type' => 'string', 'required' => true],
            'last_name' => ['prop' => 'lastName', 'type' => 'string', 'required' => true],
            'selected_value' => ['prop' => 'selectedValue', 'type' => 'string', 'required' => false],
            'search_catasto_type' => ['prop' => 'searchCatastoType', 'type' => 'enum', 'required' => false, 'enum' => SubjectCatastoType::class],
        ];
    }

    /** Nome */
    public function getFirstName(): ?string
    {
        return $this->firstName;
    }

    /** Cognome */
    public function getLastName(): ?string
    {
        return $this->lastName;
    }

    /** Passo 2: il value dell'omonimo scelto */
    public function getSelectedValue(): ?string
    {
        return $this->selectedValue;
    }

    /** Fabbricati, terreni o entrambi */
    public function getSearchCatastoType(): ?SubjectCatastoType
    {
        return $this->searchCatastoType;
    }

    /**
     * Nome
     *
     * @throws InvalidRequestException
     */
    public function withFirstName(?string $firstName): static
    {
        $copy = clone $this;
        $copy->firstName = $firstName;
        $copy->validate();

        return $copy;
    }

    /**
     * Cognome
     *
     * @throws InvalidRequestException
     */
    public function withLastName(?string $lastName): static
    {
        $copy = clone $this;
        $copy->lastName = $lastName;
        $copy->validate();

        return $copy;
    }

    /**
     * Passo 2: il value dell'omonimo scelto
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
