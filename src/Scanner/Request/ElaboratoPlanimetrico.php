<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\Scanner\Enum\ElaboratoTipoRichiesta;
use Dokicasa\Scanner\Enum\FormatoElaborato;
use Dokicasa\ScanType;

/**
 * Elaborato planimetrico (due passi: elenco, poi documento).
 *
 * POST /api/scanner/elaborato-planimetrico
 *
 * Ricerca in piu' passi: il primo risultato propone delle scelte; si rilancia la stessa
 * richiesta con withElaboratoPlanimetrico() e il valore scelto.
 *
 * ```php
 * $result = $dk->scanner->run(new ElaboratoPlanimetrico(comune: 'Roma', provincia: 'RM', foglio: '123', particella: '45'));
 * ```
 */
final class ElaboratoPlanimetrico extends AbstractScanRequest
{
    protected ?string $comune = null;

    protected ?string $provincia = null;

    protected ?string $foglio = null;

    protected ?string $particella = null;

    protected ?string $subalterno = null;

    protected ?string $elaboratoPlanimetrico = null;

    protected ?FormatoElaborato $formato = null;

    protected ?ElaboratoTipoRichiesta $tipoRichiesta = null;

    /**
     * @param string $comune Comune: nome, codice ISTAT o codice catastale (es. H501)
     * @param string $provincia Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare)
     * @param string $foglio Foglio
     * @param string $particella Particella
     * @param ?string $subalterno Subalterno
     * @param ?string $elaboratoPlanimetrico Passo 2: l'elaborato scelto dall'elenco del passo 1
     * @param FormatoElaborato|string|null $formato Formato (passo 2)
     * @param ElaboratoTipoRichiesta|string|null $tipoRichiesta Cosa chiedere (passo 2)
     *
     * @throws InvalidRequestException
     */
    public function __construct(
        string $comune,
        string $provincia,
        string $foglio,
        string $particella,
        ?string $subalterno = null,
        ?string $elaboratoPlanimetrico = null,
        FormatoElaborato|string|null $formato = null,
        ElaboratoTipoRichiesta|string|null $tipoRichiesta = null,
    ) {
        $this->comune = $comune;
        $this->provincia = $provincia;
        $this->foglio = $foglio;
        $this->particella = $particella;
        $this->subalterno = $subalterno;
        $this->elaboratoPlanimetrico = $elaboratoPlanimetrico;
        $this->formato = $this->toEnum(FormatoElaborato::class, 'formato', $formato);
        $this->tipoRichiesta = $this->toEnum(ElaboratoTipoRichiesta::class, 'tipo_richiesta', $tipoRichiesta);
        $this->validate();
    }

    public static function scanType(): ScanType
    {
        return ScanType::ElaboratoPlanimetrico;
    }

    protected static function definition(): array
    {
        return [
            'comune' => ['prop' => 'comune', 'type' => 'string', 'required' => true],
            'provincia' => ['prop' => 'provincia', 'type' => 'string', 'required' => true, 'maxLength' => 2],
            'foglio' => ['prop' => 'foglio', 'type' => 'string', 'required' => true, 'regex' => '^[A-Za-z0-9]{1,4}$', 'hint' => 'Foglio: da 1 a 4 caratteri, lettere o cifre'],
            'particella' => ['prop' => 'particella', 'type' => 'string', 'required' => true, 'regex' => '^[0-9]{1,5}(/[0-9A-Za-z]{1,4})?$', 'hint' => 'Particella: da 1 a 5 cifre, eventualmente /denominatore'],
            'subalterno' => ['prop' => 'subalterno', 'type' => 'string', 'required' => false, 'regex' => '^(?!0+$)[0-9]{1,4}$', 'hint' => 'Subalterno: da 1 a 4 cifre, diverso da 0'],
            'elaborato_planimetrico' => ['prop' => 'elaboratoPlanimetrico', 'type' => 'string', 'required' => false],
            'formato' => ['prop' => 'formato', 'type' => 'enum', 'required' => 'with:elaborato_planimetrico', 'enum' => FormatoElaborato::class],
            'tipo_richiesta' => ['prop' => 'tipoRichiesta', 'type' => 'enum', 'required' => 'with:elaborato_planimetrico', 'enum' => ElaboratoTipoRichiesta::class],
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

    /** Passo 2: l'elaborato scelto dall'elenco del passo 1 */
    public function getElaboratoPlanimetrico(): ?string
    {
        return $this->elaboratoPlanimetrico;
    }

    /** Formato (passo 2) */
    public function getFormato(): ?FormatoElaborato
    {
        return $this->formato;
    }

    /** Cosa chiedere (passo 2) */
    public function getTipoRichiesta(): ?ElaboratoTipoRichiesta
    {
        return $this->tipoRichiesta;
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

    /**
     * Passo 2: l'elaborato scelto dall'elenco del passo 1
     *
     * @throws InvalidRequestException
     */
    public function withElaboratoPlanimetrico(?string $elaboratoPlanimetrico): static
    {
        $copy = clone $this;
        $copy->elaboratoPlanimetrico = $elaboratoPlanimetrico;
        $copy->validate();

        return $copy;
    }

    /**
     * Formato (passo 2)
     *
     * @throws InvalidRequestException
     */
    public function withFormato(FormatoElaborato|string|null $formato): static
    {
        $copy = clone $this;
        $copy->formato = $copy->toEnum(FormatoElaborato::class, 'formato', $formato);
        $copy->validate();

        return $copy;
    }

    /**
     * Cosa chiedere (passo 2)
     *
     * @throws InvalidRequestException
     */
    public function withTipoRichiesta(ElaboratoTipoRichiesta|string|null $tipoRichiesta): static
    {
        $copy = clone $this;
        $copy->tipoRichiesta = $copy->toEnum(ElaboratoTipoRichiesta::class, 'tipo_richiesta', $tipoRichiesta);
        $copy->validate();

        return $copy;
    }
}
