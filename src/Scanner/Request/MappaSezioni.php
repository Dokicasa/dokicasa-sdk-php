<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\ScanType;

/**
 * Sezioni di un comune e in quale cade la particella (gratuita).
 *
 * POST /api/scanner/mappa-sezioni
 *
 * ```php
 * $result = $dk->scanner->run(new MappaSezioni(comune: 'Roma', provincia: 'RM', foglio: '123', particella: '45'));
 * ```
 */
final class MappaSezioni extends AbstractScanRequest
{
    protected ?string $comune = null;

    protected ?string $provincia = null;

    protected ?string $foglio = null;

    protected ?string $particella = null;

    protected ?string $subalterno = null;

    /**
     * @param string $comune Comune: nome, codice ISTAT o codice catastale (es. H501)
     * @param string $provincia Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare)
     * @param string $foglio Foglio
     * @param string $particella Particella
     * @param ?string $subalterno Subalterno
     *
     * @throws InvalidRequestException
     */
    public function __construct(
        string $comune,
        string $provincia,
        string $foglio,
        string $particella,
        ?string $subalterno = null,
    ) {
        $this->comune = $comune;
        $this->provincia = $provincia;
        $this->foglio = $foglio;
        $this->particella = $particella;
        $this->subalterno = $subalterno;
        $this->validate();
    }

    public static function scanType(): ScanType
    {
        return ScanType::MappaSezioni;
    }

    protected static function definition(): array
    {
        return [
            'comune' => ['prop' => 'comune', 'type' => 'string', 'required' => true],
            'provincia' => ['prop' => 'provincia', 'type' => 'string', 'required' => true, 'maxLength' => 2],
            'foglio' => ['prop' => 'foglio', 'type' => 'string', 'required' => true, 'regex' => '^[A-Za-z0-9]{1,4}$', 'hint' => 'Foglio: da 1 a 4 caratteri, lettere o cifre'],
            'particella' => ['prop' => 'particella', 'type' => 'string', 'required' => true, 'regex' => '^[0-9]{1,5}(/[0-9A-Za-z]{1,4})?$', 'hint' => 'Particella: da 1 a 5 cifre, eventualmente /denominatore'],
            'subalterno' => ['prop' => 'subalterno', 'type' => 'string', 'required' => false, 'regex' => '^[0-9]{1,4}$', 'hint' => 'Subalterno: da 1 a 4 cifre'],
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
}
