<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\Scanner\Enum\CatastoType;
use Dokicasa\ScanType;

/**
 * Unita' immobiliari di una particella, con i dati catastali.
 *
 * POST /api/scanner/catasto
 *
 * ```php
 * $result = $dk->scanner->run(new Catasto(comune: 'Roma', foglio: '123', particella: '45', searchCatastoType: CatastoType::Fabbricati));
 * ```
 */
final class Catasto extends AbstractScanRequest
{
    protected ?string $comune = null;

    protected ?string $foglio = null;

    protected ?string $particella = null;

    protected ?CatastoType $searchCatastoType = null;

    protected ?string $provincia = null;

    protected ?string $subalterno = null;

    protected ?string $sezione = null;

    protected ?string $sezioneComune = null;

    protected ?bool $withOwners = null;

    protected ?int $ownersMaxUnits = null;

    /**
     * @param string $comune Comune: nome, codice ISTAT o codice catastale (es. H501)
     * @param string $foglio Foglio
     * @param string $particella Particella
     * @param CatastoType|string $searchCatastoType Fabbricati o terreni
     * @param ?string $provincia Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare)
     * @param ?string $subalterno Subalterno
     * @param ?string $sezione Sezione censuaria, per i comuni divisi in sezioni
     * @param ?string $sezioneComune Sezione del comune, per i comuni divisi in sezioni
     * @param ?bool $withOwners Cerca anche i proprietari di ogni unita' trovata (a pagamento, per unita')
     * @param ?int $ownersMaxUnits Numero massimo di unita' di cui cercare i proprietari: oltre, non parte nulla (TOO_MANY_UNITS)
     *
     * @throws InvalidRequestException
     */
    public function __construct(
        string $comune,
        string $foglio,
        string $particella,
        CatastoType|string $searchCatastoType,
        ?string $provincia = null,
        ?string $subalterno = null,
        ?string $sezione = null,
        ?string $sezioneComune = null,
        ?bool $withOwners = null,
        ?int $ownersMaxUnits = null,
    ) {
        $this->comune = $comune;
        $this->foglio = $foglio;
        $this->particella = $particella;
        $this->searchCatastoType = $this->toEnum(CatastoType::class, 'search_catasto_type', $searchCatastoType);
        $this->provincia = $provincia;
        $this->subalterno = $subalterno;
        $this->sezione = $sezione;
        $this->sezioneComune = $sezioneComune;
        $this->withOwners = $withOwners;
        $this->ownersMaxUnits = $ownersMaxUnits;
        $this->validate();
    }

    public static function scanType(): ScanType
    {
        return ScanType::Catasto;
    }

    protected static function definition(): array
    {
        return [
            'comune' => ['prop' => 'comune', 'type' => 'string', 'required' => true],
            'foglio' => ['prop' => 'foglio', 'type' => 'string', 'required' => true, 'regex' => '^[A-Za-z0-9]{1,4}$', 'hint' => 'Foglio: da 1 a 4 caratteri, lettere o cifre'],
            'particella' => ['prop' => 'particella', 'type' => 'string', 'required' => true, 'regex' => '^[0-9]{1,5}(/[0-9A-Za-z]{1,4})?$', 'hint' => 'Particella: da 1 a 5 cifre, eventualmente /denominatore'],
            'search_catasto_type' => ['prop' => 'searchCatastoType', 'type' => 'enum', 'required' => true, 'enum' => CatastoType::class],
            'provincia' => ['prop' => 'provincia', 'type' => 'string', 'required' => false, 'maxLength' => 2],
            'subalterno' => ['prop' => 'subalterno', 'type' => 'string', 'required' => false, 'regex' => '^[0-9]{1,4}$', 'hint' => 'Subalterno: da 1 a 4 cifre'],
            'sezione' => ['prop' => 'sezione', 'type' => 'string', 'required' => false, 'regex' => '^[A-Za-z0-9]{1,3}$', 'hint' => 'Sezione: fino a 3 caratteri, lettere o cifre'],
            'sezione_comune' => ['prop' => 'sezioneComune', 'type' => 'string', 'required' => false, 'regex' => '^[A-Za-z0-9]{1,10}$', 'hint' => 'Sezione del comune: fino a 10 caratteri, lettere o cifre'],
            'with_owners' => ['prop' => 'withOwners', 'type' => 'boolean', 'required' => false],
            'owners_max_units' => ['prop' => 'ownersMaxUnits', 'type' => 'integer', 'required' => false, 'min' => 1, 'max' => 200],
        ];
    }

    /** Comune: nome, codice ISTAT o codice catastale (es. H501) */
    public function getComune(): ?string
    {
        return $this->comune;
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

    /** Fabbricati o terreni */
    public function getSearchCatastoType(): ?CatastoType
    {
        return $this->searchCatastoType;
    }

    /** Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare) */
    public function getProvincia(): ?string
    {
        return $this->provincia;
    }

    /** Subalterno */
    public function getSubalterno(): ?string
    {
        return $this->subalterno;
    }

    /** Sezione censuaria, per i comuni divisi in sezioni */
    public function getSezione(): ?string
    {
        return $this->sezione;
    }

    /** Sezione del comune, per i comuni divisi in sezioni */
    public function getSezioneComune(): ?string
    {
        return $this->sezioneComune;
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
     * Sezione censuaria, per i comuni divisi in sezioni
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

    /**
     * Sezione del comune, per i comuni divisi in sezioni
     *
     * @throws InvalidRequestException
     */
    public function withSezioneComune(?string $sezioneComune): static
    {
        $copy = clone $this;
        $copy->sezioneComune = $sezioneComune;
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
