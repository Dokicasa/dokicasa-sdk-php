<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\Scanner\Enum\Tipologia;
use Dokicasa\ScanType;

/**
 * Ricerca dell'atto di una compravendita da mese, anno e particella (visure storiche dei subalterni, poi la nota di trascrizione). Prezzo fisso a ricerca.
 *
 * POST /api/scanner/atto-compravenduto
 *
 * ```php
 * $result = $dk->scanner->run(new AttoCompravenduto(month: 7, year: 2026, comune: 'Roma', provincia: 'RM', foglio: '123', particella: '45'));
 * ```
 */
final class AttoCompravenduto extends AbstractScanRequest
{
    protected ?int $month = null;

    protected ?int $year = null;

    protected ?string $comune = null;

    protected ?string $provincia = null;

    protected ?string $foglio = null;

    protected ?string $particella = null;

    protected ?string $sezione = null;

    protected ?string $sezioneComune = null;

    /** @var list<string>|null */
    protected ?array $subalterni = null;

    protected ?bool $otherUnits = null;

    protected ?bool $includeNote = null;

    protected ?string $categoria = null;

    protected ?Tipologia $tipologia = null;

    protected ?string $classe = null;

    protected ?float $vani = null;

    protected ?float $superficie = null;

    protected ?float $rendita = null;

    protected ?float $prezzo = null;

    protected ?string $indirizzo = null;

    protected ?string $civico = null;

    protected ?string $scala = null;

    protected ?string $piano = null;

    protected ?string $interno = null;

    /**
     * @param int $month Mese della vendita (1-12)
     * @param int $year Anno della vendita
     * @param string $comune Comune: nome, codice ISTAT o codice catastale (es. H501)
     * @param string $provincia Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare)
     * @param string $foglio Foglio
     * @param string $particella Particella
     * @param ?string $sezione Sezione
     * @param ?string $sezioneComune Sezione urbana (es. Napoli, Genova)
     * @param list<string>|null $subalterni Subalterni da controllare, nell'ordine in cui leggerli. Senza, si leggono tutti quelli della particella
     * @param ?bool $otherUnits Solo con subalterni: se l'atto non e' tra quelli, prosegue con gli altri della particella
     * @param ?bool $includeNote Con false si ferma agli estremi letti in visura e non scarica la nota (pdf_path null)
     * @param ?string $categoria Dati della vendita, tutti facoltativi: fanno leggere prima i subalterni piu' simili, nessuno viene escluso. Categoria catastale: A/2, A02 o A2
     * @param Tipologia|string|null $tipologia In alternativa alla categoria, se non la si conosce
     * @param ?string $classe Classe catastale
     * @param ?float $vani Consistenza in vani catastali
     * @param ?float $superficie Superficie in mq
     * @param ?float $rendita Rendita catastale in euro
     * @param ?float $prezzo Prezzo della vendita: distingue box e cantine dalle abitazioni quando mancano categoria e tipologia
     * @param ?string $indirizzo Indirizzo
     * @param ?string $civico Numero civico
     * @param ?string $scala Scala
     * @param ?string $piano Piano: T per terra, S1 per primo interrato
     * @param ?string $interno Interno
     *
     * @throws InvalidRequestException
     */
    public function __construct(
        int $month,
        int $year,
        string $comune,
        string $provincia,
        string $foglio,
        string $particella,
        ?string $sezione = null,
        ?string $sezioneComune = null,
        ?array $subalterni = null,
        ?bool $otherUnits = null,
        ?bool $includeNote = null,
        ?string $categoria = null,
        Tipologia|string|null $tipologia = null,
        ?string $classe = null,
        ?float $vani = null,
        ?float $superficie = null,
        ?float $rendita = null,
        ?float $prezzo = null,
        ?string $indirizzo = null,
        ?string $civico = null,
        ?string $scala = null,
        ?string $piano = null,
        ?string $interno = null,
    ) {
        $this->month = $month;
        $this->year = $year;
        $this->comune = $comune;
        $this->provincia = $provincia;
        $this->foglio = $foglio;
        $this->particella = $particella;
        $this->sezione = $sezione;
        $this->sezioneComune = $sezioneComune;
        $this->subalterni = $subalterni;
        $this->otherUnits = $otherUnits;
        $this->includeNote = $includeNote;
        $this->categoria = $categoria;
        $this->tipologia = $this->toEnum(Tipologia::class, 'tipologia', $tipologia);
        $this->classe = $classe;
        $this->vani = $vani;
        $this->superficie = $superficie;
        $this->rendita = $rendita;
        $this->prezzo = $prezzo;
        $this->indirizzo = $indirizzo;
        $this->civico = $civico;
        $this->scala = $scala;
        $this->piano = $piano;
        $this->interno = $interno;
        $this->validate();
    }

    public static function scanType(): ScanType
    {
        return ScanType::AttoCompravenduto;
    }

    protected static function definition(): array
    {
        return [
            'month' => ['prop' => 'month', 'type' => 'integer', 'required' => true, 'min' => 1, 'max' => 12],
            'year' => ['prop' => 'year', 'type' => 'integer', 'required' => true, 'min' => 1970],
            'comune' => ['prop' => 'comune', 'type' => 'string', 'required' => true, 'maxLength' => 120],
            'provincia' => ['prop' => 'provincia', 'type' => 'string', 'required' => true, 'maxLength' => 2],
            'foglio' => ['prop' => 'foglio', 'type' => 'string', 'required' => true, 'regex' => '^[A-Za-z0-9]{1,4}$', 'hint' => 'Foglio: da 1 a 4 caratteri, lettere o cifre'],
            'particella' => ['prop' => 'particella', 'type' => 'string', 'required' => true, 'regex' => '^[0-9]{1,5}(/[0-9A-Za-z]{1,4})?$', 'hint' => 'Particella: da 1 a 5 cifre, eventualmente /denominatore'],
            'sezione' => ['prop' => 'sezione', 'type' => 'string', 'required' => false, 'maxLength' => 10],
            'sezione_comune' => ['prop' => 'sezioneComune', 'type' => 'string', 'required' => false, 'regex' => '^[A-Za-z0-9]{1,10}$', 'hint' => 'Sezione del comune: fino a 10 caratteri, lettere o cifre'],
            'subalterni' => ['prop' => 'subalterni', 'type' => 'list', 'required' => false, 'items' => 'string', 'regex' => '^[0-9]{1,4}$', 'maxItems' => 60, 'hint' => 'Subalterno: da 1 a 4 cifre'],
            'other_units' => ['prop' => 'otherUnits', 'type' => 'boolean', 'required' => false],
            'include_note' => ['prop' => 'includeNote', 'type' => 'boolean', 'required' => false],
            'categoria' => ['prop' => 'categoria', 'type' => 'string', 'required' => false, 'regex' => '^[A-Fa-f]\\s*/?\\s*0*[0-9]{1,2}$', 'maxLength' => 6, 'hint' => 'Categoria catastale: A/2, A02 o A2'],
            'tipologia' => ['prop' => 'tipologia', 'type' => 'enum', 'required' => false, 'enum' => Tipologia::class],
            'classe' => ['prop' => 'classe', 'type' => 'string', 'required' => false, 'maxLength' => 4],
            'vani' => ['prop' => 'vani', 'type' => 'number', 'required' => false, 'min' => 0.5, 'max' => 100],
            'superficie' => ['prop' => 'superficie', 'type' => 'number', 'required' => false, 'min' => 1, 'max' => 100000],
            'rendita' => ['prop' => 'rendita', 'type' => 'number', 'required' => false, 'min' => 0.01],
            'prezzo' => ['prop' => 'prezzo', 'type' => 'number', 'required' => false, 'min' => 1],
            'indirizzo' => ['prop' => 'indirizzo', 'type' => 'string', 'required' => false, 'maxLength' => 150],
            'civico' => ['prop' => 'civico', 'type' => 'string', 'required' => false, 'maxLength' => 10],
            'scala' => ['prop' => 'scala', 'type' => 'string', 'required' => false, 'maxLength' => 10],
            'piano' => ['prop' => 'piano', 'type' => 'string', 'required' => false, 'maxLength' => 10],
            'interno' => ['prop' => 'interno', 'type' => 'string', 'required' => false, 'maxLength' => 10],
        ];
    }

    protected static function omittedCommon(): array
    {
        return ['force_refresh'];
    }

    /** Mese della vendita (1-12) */
    public function getMonth(): ?int
    {
        return $this->month;
    }

    /** Anno della vendita */
    public function getYear(): ?int
    {
        return $this->year;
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

    /** Sezione */
    public function getSezione(): ?string
    {
        return $this->sezione;
    }

    /** Sezione urbana (es. Napoli, Genova) */
    public function getSezioneComune(): ?string
    {
        return $this->sezioneComune;
    }

    /**
     * Subalterni da controllare, nell'ordine in cui leggerli. Senza, si leggono tutti quelli della particella
     *
     * @return list<string>|null
     */
    public function getSubalterni(): ?array
    {
        return $this->subalterni;
    }

    /** Solo con subalterni: se l'atto non e' tra quelli, prosegue con gli altri della particella */
    public function getOtherUnits(): ?bool
    {
        return $this->otherUnits;
    }

    /** Con false si ferma agli estremi letti in visura e non scarica la nota (pdf_path null) */
    public function getIncludeNote(): ?bool
    {
        return $this->includeNote;
    }

    /** Dati della vendita, tutti facoltativi: fanno leggere prima i subalterni piu' simili, nessuno viene escluso. Categoria catastale: A/2, A02 o A2 */
    public function getCategoria(): ?string
    {
        return $this->categoria;
    }

    /** In alternativa alla categoria, se non la si conosce */
    public function getTipologia(): ?Tipologia
    {
        return $this->tipologia;
    }

    /** Classe catastale */
    public function getClasse(): ?string
    {
        return $this->classe;
    }

    /** Consistenza in vani catastali */
    public function getVani(): ?float
    {
        return $this->vani;
    }

    /** Superficie in mq */
    public function getSuperficie(): ?float
    {
        return $this->superficie;
    }

    /** Rendita catastale in euro */
    public function getRendita(): ?float
    {
        return $this->rendita;
    }

    /** Prezzo della vendita: distingue box e cantine dalle abitazioni quando mancano categoria e tipologia */
    public function getPrezzo(): ?float
    {
        return $this->prezzo;
    }

    /** Indirizzo */
    public function getIndirizzo(): ?string
    {
        return $this->indirizzo;
    }

    /** Numero civico */
    public function getCivico(): ?string
    {
        return $this->civico;
    }

    /** Scala */
    public function getScala(): ?string
    {
        return $this->scala;
    }

    /** Piano: T per terra, S1 per primo interrato */
    public function getPiano(): ?string
    {
        return $this->piano;
    }

    /** Interno */
    public function getInterno(): ?string
    {
        return $this->interno;
    }

    /**
     * Mese della vendita (1-12)
     *
     * @throws InvalidRequestException
     */
    public function withMonth(?int $month): static
    {
        $copy = clone $this;
        $copy->month = $month;
        $copy->validate();

        return $copy;
    }

    /**
     * Anno della vendita
     *
     * @throws InvalidRequestException
     */
    public function withYear(?int $year): static
    {
        $copy = clone $this;
        $copy->year = $year;
        $copy->validate();

        return $copy;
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

    /**
     * Sezione urbana (es. Napoli, Genova)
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
     * Subalterni da controllare, nell'ordine in cui leggerli. Senza, si leggono tutti quelli della particella
     *
     * @param list<string>|null $subalterni
     *
     * @throws InvalidRequestException
     */
    public function withSubalterni(?array $subalterni): static
    {
        $copy = clone $this;
        $copy->subalterni = $subalterni;
        $copy->validate();

        return $copy;
    }

    /**
     * Solo con subalterni: se l'atto non e' tra quelli, prosegue con gli altri della particella
     *
     * @throws InvalidRequestException
     */
    public function withOtherUnits(?bool $otherUnits): static
    {
        $copy = clone $this;
        $copy->otherUnits = $otherUnits;
        $copy->validate();

        return $copy;
    }

    /**
     * Con false si ferma agli estremi letti in visura e non scarica la nota (pdf_path null)
     *
     * @throws InvalidRequestException
     */
    public function withIncludeNote(?bool $includeNote): static
    {
        $copy = clone $this;
        $copy->includeNote = $includeNote;
        $copy->validate();

        return $copy;
    }

    /**
     * Dati della vendita, tutti facoltativi: fanno leggere prima i subalterni piu' simili, nessuno viene escluso. Categoria catastale: A/2, A02 o A2
     *
     * @throws InvalidRequestException
     */
    public function withCategoria(?string $categoria): static
    {
        $copy = clone $this;
        $copy->categoria = $categoria;
        $copy->validate();

        return $copy;
    }

    /**
     * In alternativa alla categoria, se non la si conosce
     *
     * @throws InvalidRequestException
     */
    public function withTipologia(Tipologia|string|null $tipologia): static
    {
        $copy = clone $this;
        $copy->tipologia = $copy->toEnum(Tipologia::class, 'tipologia', $tipologia);
        $copy->validate();

        return $copy;
    }

    /**
     * Classe catastale
     *
     * @throws InvalidRequestException
     */
    public function withClasse(?string $classe): static
    {
        $copy = clone $this;
        $copy->classe = $classe;
        $copy->validate();

        return $copy;
    }

    /**
     * Consistenza in vani catastali
     *
     * @throws InvalidRequestException
     */
    public function withVani(?float $vani): static
    {
        $copy = clone $this;
        $copy->vani = $vani;
        $copy->validate();

        return $copy;
    }

    /**
     * Superficie in mq
     *
     * @throws InvalidRequestException
     */
    public function withSuperficie(?float $superficie): static
    {
        $copy = clone $this;
        $copy->superficie = $superficie;
        $copy->validate();

        return $copy;
    }

    /**
     * Rendita catastale in euro
     *
     * @throws InvalidRequestException
     */
    public function withRendita(?float $rendita): static
    {
        $copy = clone $this;
        $copy->rendita = $rendita;
        $copy->validate();

        return $copy;
    }

    /**
     * Prezzo della vendita: distingue box e cantine dalle abitazioni quando mancano categoria e tipologia
     *
     * @throws InvalidRequestException
     */
    public function withPrezzo(?float $prezzo): static
    {
        $copy = clone $this;
        $copy->prezzo = $prezzo;
        $copy->validate();

        return $copy;
    }

    /**
     * Indirizzo
     *
     * @throws InvalidRequestException
     */
    public function withIndirizzo(?string $indirizzo): static
    {
        $copy = clone $this;
        $copy->indirizzo = $indirizzo;
        $copy->validate();

        return $copy;
    }

    /**
     * Numero civico
     *
     * @throws InvalidRequestException
     */
    public function withCivico(?string $civico): static
    {
        $copy = clone $this;
        $copy->civico = $civico;
        $copy->validate();

        return $copy;
    }

    /**
     * Scala
     *
     * @throws InvalidRequestException
     */
    public function withScala(?string $scala): static
    {
        $copy = clone $this;
        $copy->scala = $scala;
        $copy->validate();

        return $copy;
    }

    /**
     * Piano: T per terra, S1 per primo interrato
     *
     * @throws InvalidRequestException
     */
    public function withPiano(?string $piano): static
    {
        $copy = clone $this;
        $copy->piano = $piano;
        $copy->validate();

        return $copy;
    }

    /**
     * Interno
     *
     * @throws InvalidRequestException
     */
    public function withInterno(?string $interno): static
    {
        $copy = clone $this;
        $copy->interno = $interno;
        $copy->validate();

        return $copy;
    }
}
