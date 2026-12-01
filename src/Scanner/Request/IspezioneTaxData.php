<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\ScanType;

/**
 * Ispezione ipotecaria su un soggetto.
 *
 * POST /api/scanner/ispezione-tax-data
 *
 * ```php
 * $result = $dk->scanner->run(new IspezioneTaxData(taxCode: 'RSSMRA80A01H501U', comune: 'Roma', provincia: 'RM'));
 * ```
 */
final class IspezioneTaxData extends AbstractScanRequest
{
    protected ?string $taxCode = null;

    protected ?string $comune = null;

    protected ?string $provincia = null;

    /**
     * @param string $taxCode Codice fiscale o partita IVA
     * @param string $comune Comune, per trovare la conservatoria
     * @param string $provincia Sigla della provincia, per trovare la conservatoria
     *
     * @throws InvalidRequestException
     */
    public function __construct(
        string $taxCode,
        string $comune,
        string $provincia,
    ) {
        $this->taxCode = $taxCode;
        $this->comune = $comune;
        $this->provincia = $provincia;
        $this->validate();
    }

    public static function scanType(): ScanType
    {
        return ScanType::IspezioneTaxData;
    }

    protected static function definition(): array
    {
        return [
            'tax_code' => ['prop' => 'taxCode', 'type' => 'string', 'required' => true],
            'comune' => ['prop' => 'comune', 'type' => 'string', 'required' => 'sdk'],
            'provincia' => ['prop' => 'provincia', 'type' => 'string', 'required' => 'sdk', 'maxLength' => 2],
        ];
    }

    /** Codice fiscale o partita IVA */
    public function getTaxCode(): ?string
    {
        return $this->taxCode;
    }

    /** Comune, per trovare la conservatoria */
    public function getComune(): ?string
    {
        return $this->comune;
    }

    /** Sigla della provincia, per trovare la conservatoria */
    public function getProvincia(): ?string
    {
        return $this->provincia;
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
     * Comune, per trovare la conservatoria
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
     * Sigla della provincia, per trovare la conservatoria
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
