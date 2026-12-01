<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Unit;

use Dokicasa\OwnersLookupStatus;
use Dokicasa\Scanner\Enum\CatastoType;
use Dokicasa\Scanner\Model\ScanCreated;
use Dokicasa\Scanner\Model\ScannerRequest;
use Dokicasa\Scanner\Model\Unit;
use Dokicasa\ScannerRequestStatus;
use Dokicasa\ScanType;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TypedModelsTest extends TestCase
{
    #[Test]
    public function una_visura_finita(): void
    {
        $req = ScannerRequest::fromArray([
            'id' => 42, 'type' => 'VISURA-CATASTO', 'status' => 'SUCCESS', 'percentage' => 98,
            'created_at' => '2026-12-01T10:00:00.000000Z', 'finished_at' => '2026-12-01T10:00:27.000000Z',
            'result' => ['request_id' => 'abc', 'pdf_path' => 'https://api.dokicasa.it/api/visure/abc', 'is_nota_negativa' => false],
            'campo_futuro' => 'x',
        ]);

        self::assertSame(42, $req->getId());
        self::assertSame(ScanType::VisuraCatasto, $req->getScanType());
        self::assertSame(ScannerRequestStatus::Success, $req->getStatus());
        self::assertTrue($req->isSuccessful());
        self::assertTrue($req->isFinal());
        self::assertFalse($req->isNegative());
        self::assertSame('https://api.dokicasa.it/api/visure/abc', $req->getPdfUrl());
        self::assertSame(27, $req->getFinishedAt()?->getTimestamp() - $req->getCreatedAt()?->getTimestamp());
        self::assertSame('x', $req->get('campo_futuro'), 'i campi nuovi dell\'API restano leggibili');
        self::assertSame('abc', $req->get('result.request_id'));
        self::assertSame(98.0, $req->getPercentage());
    }

    #[Test]
    public function un_ispezione_con_esito_negativo(): void
    {
        $req = ScannerRequest::fromArray(['id' => 1, 'type' => 'ISPEZIONE-TAX-DATA', 'status' => 'SUCCESS', 'result' => ['pdf_path' => null, 'is_nota_negativa' => true]]);

        self::assertTrue($req->isNegative());
        self::assertNull($req->getPdfUrl());
    }

    #[Test]
    public function gli_stati_sconosciuti_non_rompono(): void
    {
        $req = ScannerRequest::fromArray(['id' => 1, 'type' => 'TIPO-NUOVO', 'status' => 'STATO_NUOVO']);

        self::assertNull($req->getStatus());
        self::assertNull($req->getScanType());
        self::assertFalse($req->isFinal());
        self::assertSame([], $req->getOwners());
        self::assertNull($req->getPdf());
    }

    #[Test]
    public function tax_data_torna_col_suo_tipo(): void
    {
        self::assertSame(ScanType::TaxData, ScannerRequest::fromArray(['type' => 'FISCAL_CODE'])->getScanType());
        self::assertSame(ScanType::TaxData, ScannerRequest::fromArray(['type' => 'VAT_CODE'])->getScanType());
    }

    #[Test]
    public function intestatari(): void
    {
        $req = ScannerRequest::fromArray(['type' => 'INTESTATARI-CATASTO', 'status' => 'SUCCESS', 'result' => ['intestatari' => [
            ['nome_cognome' => 'MARIO ROSSI', 'codice_fiscale' => 'RSSMRA80A01H501U', 'quota' => '1/2', 'titolarita' => 'Proprieta\''],
        ]]]);

        $owner = $req->getOwners()[0];
        self::assertSame('MARIO ROSSI', $owner->getNomeCognome());
        self::assertSame('1/2', $owner->getQuota());
        self::assertNull($owner->getDataNascita());
    }

    #[Test]
    public function persone_e_aziende(): void
    {
        $people = ScannerRequest::fromArray(['result' => ['anagrafiche' => [
            ['nome' => 'MARIO', 'cognome' => 'ROSSI', 'data_di_nascita' => '01/01/1980', 'luogo_di_nascita' => 'ROMA', 'codice_fiscale' => 'RSSMRA80A01H501U', 'value' => '1#X'],
        ]]])->getPeople();
        self::assertSame('01/01/1980', $people[0]->getDataNascita(), 'search-fiscal-code scrive data_di_nascita');
        self::assertSame('ROMA', $people[0]->getLuogoNascita());
        self::assertSame('1#X', $people[0]->getValue());

        $companies = ScannerRequest::fromArray(['result' => ['anagrafiche' => [['denominazione' => 'DOKIDOC SRL', 'sede' => 'ROMA', 'codice_fiscale' => '123']]]])->getCompanies();
        self::assertSame('DOKIDOC SRL', $companies[0]->getDenominazione());
    }

    #[Test]
    public function ricerche_in_piu_passi(): void
    {
        $omonimi = ScannerRequest::fromArray(['type' => 'IMMOBILI-BY-NAME', 'status' => 'SUCCESS', 'result' => [
            'needs_selection' => true,
            'omonimi' => [['value' => ' 3#ROSSI#MARIO ', 'cognome' => 'ROSSI', 'nome' => 'MARIO', 'data_nascita' => '01/01/1980']],
        ]]);
        self::assertTrue($omonimi->needsSelection());
        self::assertSame(' 3#ROSSI#MARIO ', $omonimi->getChoices()[0]->getValue(), 'il value torna identico: va rimandato all\'API cosi\' com\'e\'');
        self::assertSame('ROSSI', $omonimi->getChoices()[0]->getCognome());

        $vie = ScannerRequest::fromArray(['type' => 'LIST-ADDRESSES', 'result' => ['addresses' => ['53766##VIA DEI PESCATORI' => 'VIA DEI PESCATORI']]]);
        self::assertSame(['53766##VIA DEI PESCATORI' => 'VIA DEI PESCATORI'], $vie->getAddresses());
        self::assertFalse($vie->needsSelection());
    }

    #[Test]
    public function le_unita_in_sandbox_e_in_produzione_si_leggono_uguali(): void
    {
        $sandbox = Unit::fromArray(['foglio' => '368', 'particella' => '435', 'subalterno' => '5', 'categoria' => 'A02', 'rendita' => '1.239,50', 'catasto' => 'F', 'partita' => '',
            'intestatari' => [['nome_cognome' => 'MARIO ROSSI', 'quota' => '1/1']]]);
        $prod = Unit::fromArray(['foglio' => '368', 'particella' => '435', 'subalterno' => '5', 'categoria' => 'A/2', 'rendita' => 1239.5, 'catasto' => 'F', 'partita' => 'soppressa',
            'immobile' => ['soggetti' => [['nome' => 'MARIO', 'cognome' => 'ROSSI', 'codice_fiscale' => 'RSSMRA80A01H501U', 'pivot' => ['quota' => '1/1', 'titolarita' => 'Proprieta\'']]]]]);

        self::assertSame(1239.5, $sandbox->getRendita());
        self::assertSame(1239.5, $prod->getRendita());
        self::assertSame(CatastoType::Fabbricati, $prod->getCatastoType());
        self::assertSame('Fg. 368 Part. 435 Sub. 5', $prod->getCadastralReference());
        self::assertFalse($sandbox->isSuppressed());
        self::assertTrue($prod->isSuppressed());

        self::assertSame('MARIO ROSSI', $sandbox->getOwners()[0]->getNomeCognome());
        self::assertSame('1/1', $sandbox->getOwners()[0]->getQuota());
        self::assertSame('RSSMRA80A01H501U', $prod->getOwners()[0]->getCodiceFiscale());
        self::assertSame('1/1', $prod->getOwners()[0]->getQuota(), 'la quota sta nel pivot');
        self::assertTrue($prod->hasOwners());
    }

    #[Test]
    public function numeri_scritti_male_diventano_null(): void
    {
        self::assertNull(Unit::fromArray(['rendita' => 'n.d.'])->getRendita());
        self::assertNull(Unit::fromArray(['rendita' => ''])->getRendita());
        self::assertSame(80.0, Unit::fromArray(['rendita' => '80'])->getRendita());
    }

    #[Test]
    public function i_proprietari_della_ricerca(): void
    {
        $req = ScannerRequest::fromArray(['id' => 5, 'status' => 'SUCCESS', 'owners_lookup' => ['status' => 'ERROR', 'units_total' => 3, 'error' => 'boom']]);

        $lookup = $req->getOwnersLookup();
        self::assertNotNull($lookup);
        self::assertSame(OwnersLookupStatus::Error, $lookup->statusEnum());
        self::assertTrue($lookup->isFinal(), 'ERROR e\' finale: prima l\'attesa andava avanti fino al timeout');
        self::assertNull(ScannerRequest::fromArray(['id' => 5])->getOwnersLookup());
    }

    #[Test]
    public function la_risposta_al_lancio(): void
    {
        $created = ScanCreated::fromArray(['status' => 'ENQUEUED', 'scanner_request_id' => 7, 'type' => 'CATASTO', 'reused' => true, 'reused_at' => '2026-12-01T10:00:00Z']);

        self::assertSame(7, $created->getId());
        self::assertSame(ScannerRequestStatus::Enqueued, $created->getStatus());
        self::assertTrue($created->getReused());
        self::assertFalse(ScanCreated::fromArray([])->getReused());
        self::assertSame('{"status":"ENQUEUED","scanner_request_id":7,"type":"CATASTO","reused":true,"reused_at":"2026-12-01T10:00:00Z"}', json_encode($created));
    }

    #[Test]
    public function le_scelte_di_visure_e_note_in_piu_passi(): void
    {
        $visura = ScannerRequest::fromArray(['type' => 'VISURA-CATASTO', 'status' => 'SUCCESS', 'result' => [
            'needs_selection' => true,
            'rows_immobili' => [['value' => '12#F#1#2#3', 'label' => 'Fg. 1 Part. 2 Sub. 3', 'foglio' => '1', 'particella' => '2', 'subalterno' => '3']],
        ]]);
        self::assertTrue($visura->needsSelection());
        self::assertSame('12#F#1#2#3', $visura->getParcelChoices()[0]->getValue());
        self::assertSame('Fg. 1 Part. 2 Sub. 3', $visura->getParcelChoices()[0]->getLabel());
        self::assertSame('3', $visura->getParcelChoices()[0]->getSubalterno());
        self::assertSame([], $visura->getChoices(), 'getChoices() resta per gli omonimi');

        $nota = ScannerRequest::fromArray(['type' => 'NOTA-CATASTO', 'result' => ['needs_selection' => true, 'rows_telematiche' => [['value' => 'T1', 'label' => 'Nota 1']]]]);
        self::assertSame('T1', $nota->getParcelChoices()[0]->getValue());
        self::assertCount(1, $nota->getPdf()?->getRowsTelematiche() ?? []);
    }
}
