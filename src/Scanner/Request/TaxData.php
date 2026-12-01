<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\Scanner\Enum\SubjectCatastoType;
use Dokicasa\ScanType;

/**
 * Immobili intestati a un codice fiscale o a una partita IVA.
 *
 * POST /api/scanner/tax-data
 *
 * ```php
 * $result = $dk->scanner->run(new TaxData(taxCode: 'RSSMRA80A01H501U'));
 * ```
 */
final class TaxData extends AbstractScanRequest
{
    protected ?string $taxCode = null;

    protected ?string $provincia = null;

    protected ?string $comune = null;

    protected ?SubjectCatastoType $searchCatastoType = null;

    /**
     * @param string $taxCode Codice fiscale (16 caratteri) o partita IVA (11 cifre)
     * @param ?string $provincia Sigla della provincia, per limitare la ricerca
     * @param ?string $comune Comune (con il nome serve anche la provincia)
     * @param SubjectCatastoType|string|null $searchCatastoType Fabbricati, terreni o entrambi
     *
     * @throws InvalidRequestException
     */
    public function __construct(
        string $taxCode,
        ?string $provincia = null,
        ?string $comune = null,
        SubjectCatastoType|string|null $searchCatastoType = null,
    ) {
        $this->taxCode = $taxCode;
        $this->provincia = $provincia;
        $this->comune = $comune;
        $this->searchCatastoType = $this->toEnum(SubjectCatastoType::class, 'search_catasto_type', $searchCatastoType);
        $this->validate();
    }

    public static function scanType(): ScanType
    {
        return ScanType::TaxData;
    }

    protected static function definition(): array
    {
        return [
            'tax_code' => ['prop' => 'taxCode', 'type' => 'string', 'required' => true],
            'provincia' => ['prop' => 'provincia', 'type' => 'string', 'required' => false, 'maxLength' => 2],
            'comune' => ['prop' => 'comune', 'type' => 'string', 'required' => false, 'maxLength' => 100],
            'search_catasto_type' => ['prop' => 'searchCatastoType', 'type' => 'enum', 'required' => false, 'enum' => SubjectCatastoType::class],
        ];
    }

    /** Codice fiscale (16 caratteri) o partita IVA (11 cifre) */
    public function getTaxCode(): ?string
    {
        return $this->taxCode;
    }

    /** Sigla della provincia, per limitare la ricerca */
    public function getProvincia(): ?string
    {
        return $this->provincia;
    }

    /** Comune (con il nome serve anche la provincia) */
    public function getComune(): ?string
    {
        return $this->comune;
    }

    /** Fabbricati, terreni o entrambi */
    public function getSearchCatastoType(): ?SubjectCatastoType
    {
        return $this->searchCatastoType;
    }

    /**
     * Codice fiscale (16 caratteri) o partita IVA (11 cifre)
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
     * Sigla della provincia, per limitare la ricerca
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
     * Comune (con il nome serve anche la provincia)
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
