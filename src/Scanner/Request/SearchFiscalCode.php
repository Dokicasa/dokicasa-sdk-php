<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\ScanType;

/**
 * Trova il codice fiscale di una persona da nome e cognome.
 *
 * POST /api/scanner/search-fiscal-code
 *
 * ```php
 * $result = $dk->scanner->run(new SearchFiscalCode(firstName: 'Mario', lastName: 'Rossi'));
 * ```
 */
final class SearchFiscalCode extends AbstractScanRequest
{
    protected ?string $firstName = null;

    protected ?string $lastName = null;

    protected ?string $provincia = null;

    protected ?string $birthDate = null;

    /**
     * @param string $firstName Nome
     * @param string $lastName Cognome
     * @param ?string $provincia Sigla della provincia (senza: tutta Italia)
     * @param ?string $birthDate Data di nascita (AAAA-MM-GG)
     *
     * @throws InvalidRequestException
     */
    public function __construct(
        string $firstName,
        string $lastName,
        ?string $provincia = null,
        ?string $birthDate = null,
    ) {
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->provincia = $provincia;
        $this->birthDate = $birthDate;
        $this->validate();
    }

    public static function scanType(): ScanType
    {
        return ScanType::SearchFiscalCode;
    }

    protected static function definition(): array
    {
        return [
            'first_name' => ['prop' => 'firstName', 'type' => 'string', 'required' => true],
            'last_name' => ['prop' => 'lastName', 'type' => 'string', 'required' => true],
            'provincia' => ['prop' => 'provincia', 'type' => 'string', 'required' => false, 'maxLength' => 2],
            'birth_date' => ['prop' => 'birthDate', 'type' => 'string', 'required' => false, 'regex' => '^[0-9]{4}-[0-9]{2}-[0-9]{2}$', 'hint' => 'Data AAAA-MM-GG'],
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

    /** Sigla della provincia (senza: tutta Italia) */
    public function getProvincia(): ?string
    {
        return $this->provincia;
    }

    /** Data di nascita (AAAA-MM-GG) */
    public function getBirthDate(): ?string
    {
        return $this->birthDate;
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
     * Sigla della provincia (senza: tutta Italia)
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
     * Data di nascita (AAAA-MM-GG)
     *
     * @throws InvalidRequestException
     */
    public function withBirthDate(?string $birthDate): static
    {
        $copy = clone $this;
        $copy->birthDate = $birthDate;
        $copy->validate();

        return $copy;
    }
}
