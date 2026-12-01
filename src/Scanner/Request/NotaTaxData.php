<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\Scanner\Enum\TipoNota;
use Dokicasa\ScanType;

/**
 * Nota di trascrizione o iscrizione su un soggetto.
 *
 * POST /api/scanner/nota-tax-data
 *
 * ```php
 * $result = $dk->scanner->run(new NotaTaxData(taxData: 'RSSMRA80A01H501U', comune: 'Roma', provincia: 'RM', numeroRegistroParticolare: '1234', annoRegistro: '2020', tipoNota: TipoNota::Trascrizioni));
 * ```
 */
final class NotaTaxData extends AbstractScanRequest
{
    protected ?string $taxData = null;

    protected ?string $comune = null;

    protected ?string $provincia = null;

    protected ?string $numeroRegistroParticolare = null;

    protected ?string $annoRegistro = null;

    protected ?TipoNota $tipoNota = null;

    /**
     * @param string $taxData Codice fiscale o partita IVA
     * @param string $comune Comune
     * @param string $provincia Sigla della provincia
     * @param string $numeroRegistroParticolare Numero di registro particolare
     * @param string $annoRegistro Anno di registro
     * @param TipoNota|string $tipoNota Tipo di nota
     *
     * @throws InvalidRequestException
     */
    public function __construct(
        string $taxData,
        string $comune,
        string $provincia,
        string $numeroRegistroParticolare,
        string $annoRegistro,
        TipoNota|string $tipoNota,
    ) {
        $this->taxData = $taxData;
        $this->comune = $comune;
        $this->provincia = $provincia;
        $this->numeroRegistroParticolare = $numeroRegistroParticolare;
        $this->annoRegistro = $annoRegistro;
        $this->tipoNota = $this->toEnum(TipoNota::class, 'tipo_nota', $tipoNota);
        $this->validate();
    }

    public static function scanType(): ScanType
    {
        return ScanType::NotaTaxData;
    }

    protected static function definition(): array
    {
        return [
            'tax_data' => ['prop' => 'taxData', 'type' => 'string', 'required' => true],
            'comune' => ['prop' => 'comune', 'type' => 'string', 'required' => true],
            'provincia' => ['prop' => 'provincia', 'type' => 'string', 'required' => true, 'maxLength' => 2],
            'numero_registro_particolare' => ['prop' => 'numeroRegistroParticolare', 'type' => 'string', 'required' => true, 'regex' => '^[0-9]+$', 'hint' => 'Numero di registro particolare: solo cifre'],
            'anno_registro' => ['prop' => 'annoRegistro', 'type' => 'string', 'required' => true, 'regex' => '^[0-9]{4}$', 'hint' => 'Anno di 4 cifre'],
            'tipo_nota' => ['prop' => 'tipoNota', 'type' => 'enum', 'required' => true, 'enum' => TipoNota::class, 'wire' => ['PRIVILEGI_AGRARI' => 'PRIVILEGI AGRARI']],
        ];
    }

    /** Codice fiscale o partita IVA */
    public function getTaxData(): ?string
    {
        return $this->taxData;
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

    /**
     * Codice fiscale o partita IVA
     *
     * @throws InvalidRequestException
     */
    public function withTaxData(?string $taxData): static
    {
        $copy = clone $this;
        $copy->taxData = $taxData;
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
}
