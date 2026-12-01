<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\Scanner\Enum\FormatoMappa;
use Dokicasa\Scanner\Enum\MappaTipoRichiesta;
use Dokicasa\Scanner\Enum\TipoFoglio;
use Dokicasa\ScanType;

/**
 * Estratto di mappa catastale in PDF.
 *
 * POST /api/scanner/mappa-catasto
 *
 * ```php
 * $result = $dk->scanner->run(new MappaCatasto(comune: 'Roma', provincia: 'RM', foglio: '123', particella: '45', tipoRichiesta: MappaTipoRichiesta::Attualita, tipoFoglio: TipoFoglio::Intero, formato: FormatoMappa::A3));
 * ```
 */
final class MappaCatasto extends AbstractScanRequest
{
    protected ?string $comune = null;

    protected ?string $provincia = null;

    protected ?string $foglio = null;

    protected ?string $particella = null;

    protected ?MappaTipoRichiesta $tipoRichiesta = null;

    protected ?TipoFoglio $tipoFoglio = null;

    protected ?FormatoMappa $formato = null;

    protected ?string $subalterno = null;

    protected ?string $sezione = null;

    /**
     * @param string $comune Comune: nome, codice ISTAT o codice catastale (es. H501)
     * @param string $provincia Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare)
     * @param string $foglio Foglio
     * @param string $particella Particella
     * @param MappaTipoRichiesta|string $tipoRichiesta Mappa attuale o storica
     * @param TipoFoglio|string $tipoFoglio Foglio intero o mappe limitrofe
     * @param FormatoMappa|string $formato Formato (A4 non ammesso con il foglio intero)
     * @param ?string $subalterno Subalterno
     * @param ?string $sezione Sezione
     *
     * @throws InvalidRequestException
     */
    public function __construct(
        string $comune,
        string $provincia,
        string $foglio,
        string $particella,
        MappaTipoRichiesta|string $tipoRichiesta,
        TipoFoglio|string $tipoFoglio,
        FormatoMappa|string $formato,
        ?string $subalterno = null,
        ?string $sezione = null,
    ) {
        $this->comune = $comune;
        $this->provincia = $provincia;
        $this->foglio = $foglio;
        $this->particella = $particella;
        $this->tipoRichiesta = $this->toEnum(MappaTipoRichiesta::class, 'tipo_richiesta', $tipoRichiesta);
        $this->tipoFoglio = $this->toEnum(TipoFoglio::class, 'tipo_foglio', $tipoFoglio);
        $this->formato = $this->toEnum(FormatoMappa::class, 'formato', $formato);
        $this->subalterno = $subalterno;
        $this->sezione = $sezione;
        $this->validate();
    }

    public static function scanType(): ScanType
    {
        return ScanType::MappaCatasto;
    }

    protected static function definition(): array
    {
        return [
            'comune' => ['prop' => 'comune', 'type' => 'string', 'required' => true],
            'provincia' => ['prop' => 'provincia', 'type' => 'string', 'required' => true, 'maxLength' => 2],
            'foglio' => ['prop' => 'foglio', 'type' => 'string', 'required' => true, 'regex' => '^[A-Za-z0-9]{1,4}$', 'hint' => 'Foglio: da 1 a 4 caratteri, lettere o cifre'],
            'particella' => ['prop' => 'particella', 'type' => 'string', 'required' => true, 'regex' => '^[0-9]{1,5}(/[0-9A-Za-z]{1,4})?$', 'hint' => 'Particella: da 1 a 5 cifre, eventualmente /denominatore'],
            'tipo_richiesta' => ['prop' => 'tipoRichiesta', 'type' => 'enum', 'required' => true, 'enum' => MappaTipoRichiesta::class],
            'tipo_foglio' => ['prop' => 'tipoFoglio', 'type' => 'enum', 'required' => true, 'enum' => TipoFoglio::class],
            'formato' => ['prop' => 'formato', 'type' => 'enum', 'required' => true, 'enum' => FormatoMappa::class],
            'subalterno' => ['prop' => 'subalterno', 'type' => 'string', 'required' => false, 'regex' => '^(?!0+$)[0-9]{1,4}$', 'hint' => 'Subalterno: da 1 a 4 cifre, diverso da 0'],
            'sezione' => ['prop' => 'sezione', 'type' => 'string', 'required' => false, 'regex' => '^[A-Za-z0-9]{1,3}$', 'hint' => 'Sezione: fino a 3 caratteri, lettere o cifre'],
        ];
    }

    protected static function crossRules(): array
    {
        return [['when' => ['tipo_foglio' => 'INTERO'], 'forbid' => ['formato' => ['A4']], 'message' => 'Il formato A4 non e\' consentito con il foglio intero: usare A3 o SCALA_ORIGINARIA']];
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

    /** Mappa attuale o storica */
    public function getTipoRichiesta(): ?MappaTipoRichiesta
    {
        return $this->tipoRichiesta;
    }

    /** Foglio intero o mappe limitrofe */
    public function getTipoFoglio(): ?TipoFoglio
    {
        return $this->tipoFoglio;
    }

    /** Formato (A4 non ammesso con il foglio intero) */
    public function getFormato(): ?FormatoMappa
    {
        return $this->formato;
    }

    /** Subalterno */
    public function getSubalterno(): ?string
    {
        return $this->subalterno;
    }

    /** Sezione */
    public function getSezione(): ?string
    {
        return $this->sezione;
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
     * Mappa attuale o storica
     *
     * @throws InvalidRequestException
     */
    public function withTipoRichiesta(MappaTipoRichiesta|string|null $tipoRichiesta): static
    {
        $copy = clone $this;
        $copy->tipoRichiesta = $copy->toEnum(MappaTipoRichiesta::class, 'tipo_richiesta', $tipoRichiesta);
        $copy->validate();

        return $copy;
    }

    /**
     * Foglio intero o mappe limitrofe
     *
     * @throws InvalidRequestException
     */
    public function withTipoFoglio(TipoFoglio|string|null $tipoFoglio): static
    {
        $copy = clone $this;
        $copy->tipoFoglio = $copy->toEnum(TipoFoglio::class, 'tipo_foglio', $tipoFoglio);
        $copy->validate();

        return $copy;
    }

    /**
     * Formato (A4 non ammesso con il foglio intero)
     *
     * @throws InvalidRequestException
     */
    public function withFormato(FormatoMappa|string|null $formato): static
    {
        $copy = clone $this;
        $copy->formato = $copy->toEnum(FormatoMappa::class, 'formato', $formato);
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
     * Sezione
     *
     * @throws InvalidRequestException
     */
    public function withSezione(?string $sezione): static
    {
        $copy = clone $this;
        $copy->sezione = $sezione;
        $copy->validate();

        return $copy;
    }
}
