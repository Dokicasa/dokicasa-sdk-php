<?php

declare(strict_types=1);

namespace Dokicasa\Scanner\Model\Concerns;

use Dokicasa\Scanner\Model\AttoCompravendutoResult;
use Dokicasa\Scanner\Model\Choice;
use Dokicasa\Scanner\Model\Company;
use Dokicasa\Scanner\Model\Owner;
use Dokicasa\Scanner\Model\PdfResult;
use Dokicasa\Scanner\Model\Person;
use Dokicasa\Scanner\Model\SectionsResult;
use Dokicasa\Scanner\Model\Unit;
use Dokicasa\ScannerRequestStatus;
use Dokicasa\ScanType;

/**
 * Letture comode del risultato di una ricerca, una per famiglia di tipi. Il campo `result`
 * dell'API cambia forma a seconda del tipo: qui ogni metodo sa dove guardare e restituisce
 * vuoto/null quando il risultato non e' di quella famiglia.
 *
 * @phpstan-require-extends \Dokicasa\Scanner\Model\AbstractModel
 */
trait ScannerRequestResults
{
    /**
     * Il tipo di ricerca. Le ricerche tax-data l'API le salva come FISCAL_CODE o VAT_CODE:
     * qui tornano TaxData.
     */
    public function getScanType(): ?ScanType
    {
        $type = strtolower((string) $this->getType());
        if (in_array($type, ['fiscal_code', 'vat_code'], true)) {
            return ScanType::TaxData;
        }

        return ScanType::tryFrom($type);
    }

    /** Finita: completata, fallita o annullata. */
    public function isFinal(): bool
    {
        return $this->getStatus()?->isFinal() ?? false;
    }

    public function isSuccessful(): bool
    {
        return $this->getStatus() === ScannerRequestStatus::Success;
    }

    public function isFailed(): bool
    {
        return in_array($this->getStatus(), [ScannerRequestStatus::Error, ScannerRequestStatus::Cancelled], true);
    }

    /**
     * Esito negativo: la ricerca e' andata a buon fine ma non c'e' niente (es. nessuna
     * formalita' nell'ispezione).
     */
    public function isNegative(): bool
    {
        return ($this->getIsEsitoNegativo() ?? false) || ($this->getPdf()?->getIsNotaNegativa() ?? false);
    }

    /** Il documento delle ricerche che rendono un PDF (visure, ispezioni, note, mappe, elaborati). */
    public function getPdf(): ?PdfResult
    {
        $result = $this->resultArray();
        $pdfKeys = ['pdf_path', 'is_nota_negativa', 'rows_immobili', 'rows_telematiche'];
        if (array_intersect($pdfKeys, array_keys($result)) === []) {
            return null;
        }

        return PdfResult::fromArray($result);
    }

    /** URL del PDF, da scaricare con $dk->scanner->downloadDocument(). */
    public function getPdfUrl(): ?string
    {
        return $this->getPdf()?->getPdfPath();
    }

    /**
     * La ricerca chiede di scegliere prima di andare avanti (omonimi di immobili-by-name,
     * particella cambiata nelle visure): rilanciarla con withSelectedValue($scelta->getValue()).
     */
    public function needsSelection(): bool
    {
        return ($this->resultArray()['needs_selection'] ?? false) === true;
    }

    /**
     * Le persone fra cui scegliere al passo 1 di immobili-by-name. Per visure, ispezioni e
     * note in piu' passi vedi getParcelChoices().
     *
     * @return list<Person>
     */
    public function getChoices(): array
    {
        return Person::listOf(is_array($this->resultArray()['omonimi'] ?? null) ? $this->resultArray()['omonimi'] : []);
    }

    /**
     * Le scelte proposte da una visura, un'ispezione o una nota in piu' passi
     * (`enable_multi_step`): gli immobili (rows_immobili) o le note telematiche
     * (rows_telematiche). Si rilancia la stessa richiesta con withSelectedValue($scelta->getValue()).
     *
     * @return list<Choice>
     */
    public function getParcelChoices(): array
    {
        $result = $this->resultArray();
        foreach (['rows_immobili', 'rows_telematiche'] as $key) {
            if (is_array($result[$key] ?? null) && $result[$key] !== []) {
                return Choice::listOf($result[$key]);
            }
        }

        return [];
    }

    /**
     * Le vie trovate al passo 1 di list-addresses: chiave (address_value) => via.
     *
     * @return array<string, string>
     */
    public function getAddresses(): array
    {
        $addresses = $this->resultArray()['addresses'] ?? null;
        $out = [];
        foreach (is_array($addresses) ? $addresses : [] as $key => $label) {
            if (is_scalar($label)) {
                $out[(string) $key] = (string) $label;
            }
        }

        return $out;
    }

    /**
     * Gli intestatari trovati da intestatari-catasto.
     *
     * @return list<Owner>
     */
    public function getOwners(): array
    {
        $rows = $this->resultArray()['intestatari'] ?? null;

        return Owner::listOf(is_array($rows) ? $rows : []);
    }

    /**
     * Le persone trovate da search-fiscal-code.
     *
     * @return list<Person>
     */
    public function getPeople(): array
    {
        $rows = $this->resultArray()['anagrafiche'] ?? null;

        return Person::listOf(is_array($rows) ? $rows : []);
    }

    /**
     * Le aziende trovate da search-company.
     *
     * @return list<Company>
     */
    public function getCompanies(): array
    {
        $rows = $this->resultArray()['anagrafiche'] ?? null;

        return Company::listOf(is_array($rows) ? $rows : []);
    }

    /** Le sezioni del comune (mappa-sezioni, o un comune diviso in sezioni). */
    public function getSections(): ?SectionsResult
    {
        $result = $this->resultArray();

        return array_key_exists('sezioni', $result) ? SectionsResult::fromArray($result) : null;
    }

    /**
     * Il risultato di atto-compravenduto: avanzamento (stage, units_checked/units_total, units)
     * mentre la ricerca gira, poi l'atto trovato (found, atti, pdf_path). null per gli altri tipi.
     */
    public function getAttoCompravenduto(): ?AttoCompravendutoResult
    {
        $result = $this->resultArray();
        $isAtto = (is_array($this->getResult()) && $this->getScanType() === ScanType::AttoCompravenduto)
            || ($this->getScanType() === null && array_key_exists('stage', $result) && array_key_exists('units_checked', $result));

        return $isAtto ? AttoCompravendutoResult::fromArray($result) : null;
    }

    /**
     * Le unita' gia' dentro il risultato. Le ricerche di unita' in produzione le danno
     * invece pagina per pagina: per leggerle tutte usare $dk->scanner->units($id), che
     * guarda in tutti e due i posti.
     *
     * @return list<Unit>
     */
    public function getInlineUnits(): array
    {
        $rows = $this->resultArray()['immobili'] ?? null;

        return Unit::listOf(is_array($rows) ? $rows : []);
    }

    /** @return array<array-key, mixed> */
    private function resultArray(): array
    {
        $result = $this->getResult();

        return is_array($result) ? $result : [];
    }
}
