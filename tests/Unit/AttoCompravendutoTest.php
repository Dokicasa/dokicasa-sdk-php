<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Unit;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\Scanner\Enum\AttoStage;
use Dokicasa\Scanner\Enum\AttoUnitStatus;
use Dokicasa\Scanner\Enum\NotaStatus;
use Dokicasa\Scanner\Enum\Tipologia;
use Dokicasa\Scanner\Model\Atto;
use Dokicasa\Scanner\Model\AttoCompravendutoResult;
use Dokicasa\Scanner\Model\ScannerRequest;
use Dokicasa\Scanner\Request\AttoCompravenduto;
use Dokicasa\ScanType;
use Dokicasa\Tests\Support\RecordedRequest;
use Dokicasa\Tests\Support\TestCase;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;

/** Ricerca atto-compravenduto: parametri number e list, risultato con mappe di modelli. */
final class AttoCompravendutoTest extends TestCase
{
    private const DONE = <<<'JSON'
        {"stage":"DONE","found":true,"units_total":1,"units_checked":1,"units":{"1":{"status":"DONE","scanner_request_id":2925001,"score":40,"matched":["categoria"],"atti":[{"date":"10/07/2026","month":7,"year":2026,"notary":"CHIAVASSA ANTONIO","notary_seat":"GENOVA (GE)","repertorio":"77064","description":"COMPRAVENDITA","is_sale":true,"registro_particolare":"19929","anno_registro":"2026","conservatoria":"GENOVA","recorded_at":"14/07/2026"}]}},"ranked_by":["categoria"],"atti":{"19929/2026":{"date":"10/07/2026","month":7,"year":2026,"notary":"CHIAVASSA ANTONIO","repertorio":"77064","description":"COMPRAVENDITA","is_sale":true,"registro_particolare":"19929","anno_registro":"2026","conservatoria":"GENOVA","recorded_at":"14/07/2026","matched_on":"deed_date","key":"19929/2026","subalterni":["1"],"visura_request_id":2925001,"nota_request_id":2925012,"nota_status":"DONE","pdf_path":"https://api.dokicasa.it/api/visure/2085015445"}},"message":"Atto trovato","pdf_path":"https://api.dokicasa.it/api/visure/2085015445","request_id":"2085015445","is_nota_negativa":false}
        JSON;

    private static function request(): AttoCompravenduto
    {
        return new AttoCompravenduto(month: 7, year: 2026, comune: 'Genova', provincia: 'GE', foglio: '12', particella: '345');
    }

    /** @return array<string, string> */
    private static function errorsOf(callable $build): array
    {
        try {
            $build();
        } catch (InvalidRequestException $e) {
            return $e->errors();
        }
        self::fail('attesa InvalidRequestException');
    }

    /** @param array<array-key, mixed> $result */
    private static function scannerRequest(array $result, string $status = 'SUCCESS'): ScannerRequest
    {
        return ScannerRequest::fromArray(['id' => 2925000, 'type' => 'ATTO-COMPRAVENDUTO', 'status' => $status, 'result' => $result]);
    }

    #[Test]
    public function produce_i_parametri_dell_api(): void
    {
        $req = self::request()
            ->withSubalterni(['1', '2', '15'])
            ->withVani(4.5)
            ->withRendita(0.01)
            ->withPrezzo(150000)
            ->withCategoria('A/2')
            ->withTipologia('posto_auto')
            ->withIncludeNote(false)
            ->withForceRefresh();

        self::assertSame(ScanType::AttoCompravenduto, $req->type());
        self::assertSame(Tipologia::PostoAuto, $req->getTipologia());
        self::assertSame(150000.0, $req->getPrezzo());
        self::assertSame([
            'month' => 7, 'year' => 2026, 'comune' => 'Genova', 'provincia' => 'GE', 'foglio' => '12', 'particella' => '345',
            'subalterni' => ['1', '2', '15'], 'include_note' => false, 'categoria' => 'A/2', 'tipologia' => 'posto_auto',
            'vani' => 4.5, 'rendita' => 0.01, 'prezzo' => 150000.0,
        ], $req->toArray(), 'force_refresh non va inviato: il tipo non lo accetta');
    }

    #[Test]
    public function numeri_decimali_con_minimo_e_massimo(): void
    {
        self::assertSame(['vani' => 'da 0,5 a 100'], self::errorsOf(fn () => self::request()->withVani(0.4)));
        self::assertSame(['vani' => 'da 0,5 a 100'], self::errorsOf(fn () => self::request()->withVani(100.5)));
        self::assertSame(['rendita' => 'almeno 0,01'], self::errorsOf(fn () => self::request()->withRendita(0.001)));
        self::assertSame(['year' => 'almeno 1970'], self::errorsOf(fn () => new AttoCompravenduto(month: 1, year: 1969, comune: 'Genova', provincia: 'GE', foglio: '1', particella: '2')));
        self::assertSame(['month' => 'da 1 a 12'], self::errorsOf(fn () => new AttoCompravenduto(month: 13, year: 2026, comune: 'Genova', provincia: 'GE', foglio: '1', particella: '2')));
        self::assertSame(0.5, self::request()->withVani(0.5)->getVani(), 'il minimo e\' compreso');
        self::assertSame(['vani' => 'numero non valido'], self::errorsOf(fn () => self::request()->withVani(NAN)));
    }

    #[Test]
    public function liste_con_pattern_per_elemento_e_massimo_di_elementi(): void
    {
        self::assertSame(
            ['subalterni' => "elemento 2 ('7a'): Subalterno: da 1 a 4 cifre"],
            self::errorsOf(fn () => self::request()->withSubalterni(['1', '7a'])),
        );
        self::assertSame(
            ['subalterni' => 'al massimo 60 elementi'],
            self::errorsOf(fn () => self::request()->withSubalterni(array_map('strval', range(1, 61)))),
        );
        self::assertCount(60, self::request()->withSubalterni(array_map('strval', range(1, 60)))->getSubalterni() ?? []);
        self::assertSame(
            ['subalterni' => 'elemento 1: atteso stringa'],
            self::errorsOf(fn () => self::request()->withSubalterni([7])), // @phpstan-ignore argument.type
        );
        self::assertArrayNotHasKey('subalterni', self::request()->withSubalterni([])->toArray(), 'lista vuota = parametro assente');
    }

    #[Test]
    public function categoria_e_tipologia(): void
    {
        foreach (['A/2', 'A02', 'a2', 'C 6'] as $ok) {
            self::assertSame($ok, self::request()->withCategoria($ok)->getCategoria());
        }
        self::assertSame(['categoria' => 'Categoria catastale: A/2, A02 o A2'], self::errorsOf(fn () => self::request()->withCategoria('Z/9')));
        self::assertArrayHasKey('tipologia', self::errorsOf(fn () => self::request()->withTipologia('castello')));
        self::assertSame('Posto auto', Tipologia::PostoAuto->label());
    }

    #[Test]
    public function from_array_converte_numeri_e_liste(): void
    {
        $req = AttoCompravenduto::fromArray([
            'month' => '7', 'year' => 2026, 'comune' => 'Genova', 'provincia' => 'GE', 'foglio' => '12', 'particella' => '345',
            'subalterni' => [1, '2'], 'vani' => '4,5', 'superficie' => 80, 'force_refresh' => true,
        ]);

        self::assertSame(['1', '2'], $req->getSubalterni());
        self::assertSame(4.5, $req->getVani());
        self::assertSame(80.0, $req->getSuperficie());
        self::assertArrayNotHasKey('force_refresh', $req->toArray());

        self::assertSame(['vani' => 'tipo non valido: atteso number'], self::errorsOf(fn () => AttoCompravenduto::fromArray([
            'month' => 7, 'year' => 2026, 'comune' => 'Genova', 'provincia' => 'GE', 'foglio' => '12', 'particella' => '345', 'vani' => 'tanti',
        ])));
        self::assertSame(['subalterni' => 'tipo non valido: atteso una lista'], self::errorsOf(fn () => AttoCompravenduto::fromArray([
            'month' => 7, 'year' => 2026, 'comune' => 'Genova', 'provincia' => 'GE', 'foglio' => '12', 'particella' => '345', 'subalterni' => '1,2',
        ])));
    }

    #[Test]
    public function risultato_concluso(): void
    {
        $req = self::scannerRequest(json_decode(self::DONE, true, 512, JSON_THROW_ON_ERROR));

        self::assertSame(ScanType::AttoCompravenduto, $req->getScanType());
        $atto = $req->getAttoCompravenduto();
        self::assertInstanceOf(AttoCompravendutoResult::class, $atto);
        self::assertSame(AttoStage::Done, $atto->getStage());
        self::assertTrue($atto->isDone());
        self::assertTrue($atto->getFound());
        self::assertSame(100, $atto->getProgress());
        self::assertSame(1, $atto->getUnitsTotal());
        self::assertSame(['categoria'], $atto->getRankedBy());
        self::assertSame('Atto trovato', $atto->getMessage());
        self::assertFalse($atto->getIsNotaNegativa());
        self::assertSame('https://api.dokicasa.it/api/visure/2085015445', $atto->getPdfPath());
        self::assertSame('https://api.dokicasa.it/api/visure/2085015445', $req->getPdfUrl(), 'il PDF si raggiunge anche come per le altre ricerche');

        $units = $atto->getUnits();
        self::assertSame([1], array_keys($units), 'la chiave "1" in PHP diventa int');
        $unit = $units[1];
        self::assertSame(AttoUnitStatus::Done, $unit->getStatus());
        self::assertTrue($unit->getStatus()->isFinal());
        self::assertSame(2925001, $unit->getScannerRequestId());
        self::assertSame(40.0, $unit->getScore());
        self::assertSame(['categoria'], $unit->getMatched());
        self::assertCount(1, $unit->getAtti());
        self::assertSame('GENOVA (GE)', $unit->getAtti()[0]->getNotarySeat());
        self::assertTrue($unit->getAtti()[0]->getIsSale());

        $atti = $atto->getAtti();
        self::assertSame(['19929/2026'], array_keys($atti));
        $found = $atto->getFoundAtto();
        self::assertInstanceOf(Atto::class, $found);
        self::assertSame($atti['19929/2026']->raw(), $found->raw());
        self::assertSame('CHIAVASSA ANTONIO', $found->getNotary());
        self::assertSame(7, $found->getMonth());
        self::assertSame(2026, $found->getYear());
        self::assertSame(['1'], $found->getSubalterni());
        self::assertSame(NotaStatus::Done, $found->getNotaStatus());
        self::assertSame(2925012, $found->getNotaRequestId());
        self::assertSame('deed_date', $found->getMatchedOn());
    }

    #[Test]
    public function risultato_in_corso_con_mappe_vuote_come_liste(): void
    {
        $req = self::scannerRequest([
            'stage' => 'VISURE', 'found' => null, 'units_total' => 23, 'units_checked' => 7,
            'units' => ['1' => ['status' => 'DONE', 'atti' => []], '2' => ['status' => 'DISPATCHED'], '3' => ['status' => 'PENDING']],
            'atti' => [],
        ], 'SCANNING');

        $atto = $req->getAttoCompravenduto();
        self::assertNotNull($atto);
        self::assertSame(AttoStage::Visure, $atto->getStage());
        self::assertFalse($atto->isDone());
        self::assertNull($atto->getFound());
        self::assertSame(30, $atto->getProgress());
        self::assertSame([], $atto->getAtti(), '[] al posto di {}');
        self::assertNull($atto->getFoundAtto());
        self::assertSame([], $atto->getRankedBy());
        self::assertCount(3, $atto->getUnits());
        self::assertSame(AttoUnitStatus::Dispatched, $atto->getUnits()[2]->getStatus());
        self::assertFalse($atto->getUnits()[2]->getStatus()->isFinal());
        self::assertSame([], $atto->getUnits()[2]->getMatched());

        $empty = self::scannerRequest(['stage' => 'LISTING', 'units' => [], 'atti' => []], 'SCANNING')->getAttoCompravenduto();
        self::assertNotNull($empty);
        self::assertSame([], $empty->getUnits());
        self::assertSame(0, $empty->getUnitsTotal());
        self::assertSame(0, $empty->getProgress());
    }

    #[Test]
    public function negli_altri_tipi_non_c_e(): void
    {
        $visura = ScannerRequest::fromArray(['id' => 1, 'type' => 'VISURA-CATASTO', 'status' => 'SUCCESS', 'result' => ['pdf_path' => 'x']]);
        self::assertNull($visura->getAttoCompravenduto());
        self::assertNull(ScannerRequest::fromArray(['id' => 1, 'type' => 'ATTO-COMPRAVENDUTO', 'status' => 'ENQUEUED'])->getAttoCompravenduto());
    }

    #[Test]
    public function run_e_download_dell_atto(): void
    {
        $result = json_decode(self::DONE, true, 512, JSON_THROW_ON_ERROR);
        $http = self::fake(fn (RecordedRequest $req) => match (true) {
            $req->method === 'POST' => self::json(201, ['status' => 'ENQUEUED', 'scanner_request_id' => 2925000, 'type' => 'ATTO-COMPRAVENDUTO']),
            str_ends_with($req->path, '/status') => self::json(200, ['id' => 2925000, 'status' => 'SUCCESS', 'percentage' => 98]),
            str_starts_with($req->path, '/api/visure/') => new Response(200, ['Content-Type' => 'application/pdf'], '%PDF-1.4 atto'),
            default => self::json(200, ['id' => 2925000, 'type' => 'ATTO-COMPRAVENDUTO', 'status' => 'SUCCESS', 'result' => $result]),
        });
        $scanner = $this->client($http)->scanner;

        $done = $scanner->run(self::request()->withSubalterni(['1']));
        self::assertSame('/api/scanner/atto-compravenduto', $http->call(0)->path);
        $body = $http->call(0)->body;
        self::assertIsArray($body);
        self::assertSame(['1'], $body['subalterni'] ?? null);

        $atto = $done->getAttoCompravenduto()?->getFoundAtto();
        self::assertNotNull($atto);
        self::assertSame('%PDF-1.4 atto', $scanner->downloadDocument($atto)->contents());
        self::assertSame('/api/visure/2085015445', $http->last()->path);
        self::assertSame('%PDF-1.4 atto', $scanner->downloadDocument($done)->contents());
    }
}
