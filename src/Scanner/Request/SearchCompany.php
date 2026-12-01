<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\ScanType;

/**
 * Trova un'azienda dalla ragione sociale.
 *
 * POST /api/scanner/search-company
 *
 * ```php
 * $result = $dk->scanner->run(new SearchCompany(companyName: 'Dokidoc'));
 * ```
 */
final class SearchCompany extends AbstractScanRequest
{
    protected ?string $companyName = null;

    protected ?string $provincia = null;

    /**
     * @param string $companyName Ragione sociale
     * @param ?string $provincia Sigla della provincia
     *
     * @throws InvalidRequestException
     */
    public function __construct(
        string $companyName,
        ?string $provincia = null,
    ) {
        $this->companyName = $companyName;
        $this->provincia = $provincia;
        $this->validate();
    }

    public static function scanType(): ScanType
    {
        return ScanType::SearchCompany;
    }

    protected static function definition(): array
    {
        return [
            'company_name' => ['prop' => 'companyName', 'type' => 'string', 'required' => true, 'minLength' => 2, 'maxLength' => 150],
            'provincia' => ['prop' => 'provincia', 'type' => 'string', 'required' => false, 'maxLength' => 2],
        ];
    }

    /** Ragione sociale */
    public function getCompanyName(): ?string
    {
        return $this->companyName;
    }

    /** Sigla della provincia */
    public function getProvincia(): ?string
    {
        return $this->provincia;
    }

    /**
     * Ragione sociale
     *
     * @throws InvalidRequestException
     */
    public function withCompanyName(?string $companyName): static
    {
        $copy = clone $this;
        $copy->companyName = $companyName;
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
}
