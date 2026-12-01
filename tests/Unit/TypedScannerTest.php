<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Unit;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\Scanner\Enum\CatastoType;
use Dokicasa\Scanner\Enum\TipoVisura;
use Dokicasa\Scanner\Model\ScannerRequest;
use Dokicasa\Scanner\Request\Catasto;
use Dokicasa\Scanner\Request\VisuraCatasto;
use Dokicasa\Tests\Support\RecordedRequest;
use Dokicasa\Tests\Support\TestCase;
use PHPUnit\Framework\Attributes\Test;

/** Le richieste tipizzate e i modelli passati per ScannerResource, con un server finto. */
final class TypedScannerTest extends TestCase
{
    #[Test]
    public function run_con_una_richiesta_tipizzata(): void
    {
        $polls = 0;
        $http = self::fake(function (RecordedRequest $req) use (&$polls) {
            return match (true) {
                $req->method === 'POST' => self::json(201, ['status' => 'ENQUEUED', 'scanner_request_id' => 42, 'type' => 'VISURA-CATASTO']),
                $req->path === '/api/scanner-request/42/status' => self::json(200, ['id' => 42, 'status' => $polls++ < 1 ? 'SCANNING' : 'SUCCESS', 'percentage' => 50]),
                default => self::json(200, ['id' => 42, 'type' => 'VISURA-CATASTO', 'status' => 'SUCCESS', 'result' => ['pdf_path' => 'https://api.dokicasa.it/api/visure/x']]),
            };
        });
        $progress = [];

        $visura = $this->client($http)->scanner->run(
            new VisuraCatasto(comune: 'Roma', provincia: 'RM', foglio: '123', particella: '45', tipoVisura: TipoVisura::Analitica),
            ['onProgress' => static function (array $p) use (&$progress): void {
                $progress[] = $p['status'];
            }],
        );

        self::assertInstanceOf(ScannerRequest::class, $visura);
        self::assertTrue($visura->isSuccessful());
        self::assertSame('https://api.dokicasa.it/api/visure/x', $visura->getPdfUrl());
        self::assertSame('/api/scanner/visura-catasto', $http->call(0)->path);
        self::assertSame(['comune' => 'Roma', 'provincia' => 'RM', 'foglio' => '123', 'particella' => '45', 'tipo_visura' => 'ANALITICA'], $http->call(0)->body);
        self::assertContains('SCANNING', $progress, 'le opzioni passano come secondo argomento');
    }

    #[Test]
    public function create_e_wait_for(): void
    {
        $http = self::fake(fn (RecordedRequest $req) => match (true) {
            $req->method === 'POST' => self::json(201, ['status' => 'ENQUEUED', 'scanner_request_id' => 9, 'type' => 'CATASTO']),
            str_ends_with($req->path, '/status') => self::json(200, ['id' => 9, 'status' => 'SUCCESS', 'percentage' => 98]),
            default => self::json(200, ['id' => 9, 'type' => 'CATASTO', 'status' => 'SUCCESS', 'result' => ['has_soppressi' => false, 'immobili' => []]]),
        });
        $scanner = $this->client($http)->scanner;

        $created = $scanner->create(new Catasto(comune: 'Roma', foglio: '1', particella: '2', searchCatastoType: CatastoType::Fabbricati));
        self::assertSame(9, $created->getId());

        self::assertSame(9, $scanner->waitFor($created)->getId());
        self::assertSame(9, $scanner->find(9)->getId());
    }

    #[Test]
    public function lo_stile_ad_array_resta_uguale(): void
    {
        $http = self::fake(fn () => self::json(201, ['status' => 'ENQUEUED', 'scanner_request_id' => 3, 'type' => 'CATASTO']));

        $created = $this->client($http)->scanner->create('catasto', ['comune' => 'Roma']);

        self::assertSame(['status' => 'ENQUEUED', 'scanner_request_id' => 3, 'type' => 'CATASTO'], $created);
    }

    #[Test]
    public function una_richiesta_non_valida_non_parte(): void
    {
        $http = self::fake(fn () => self::json(201, []));

        try {
            $this->client($http)->scanner->run(new VisuraCatasto(comune: 'Roma', provincia: 'RM', foglio: '123', particella: 'x', tipoVisura: TipoVisura::Analitica));
            self::fail('attesa InvalidRequestException');
        } catch (InvalidRequestException) {
        }
        self::assertSame([], $http->byMethod('POST'));
    }

    #[Test]
    public function units_dal_risultato_in_sandbox(): void
    {
        $http = self::fake(fn () => self::json(200, ['id' => 5, 'type' => 'CATASTO', 'status' => 'SUCCESS', 'result' => ['immobili' => [
            ['foglio' => '1', 'particella' => '2', 'subalterno' => '1', 'rendita' => '100,00'],
            ['foglio' => '1', 'particella' => '2', 'subalterno' => '2', 'rendita' => '200,00'],
        ]]]));

        $units = iterator_to_array($this->client($http)->scanner->units(5), false);

        self::assertCount(2, $units);
        self::assertSame(200.0, $units[1]->getRendita());
        self::assertCount(2, $http->byMethod('GET'), '/results vuoto: si usano le unita\' del risultato');
    }

    #[Test]
    public function units_pagina_per_pagina_in_produzione(): void
    {
        $http = self::fake(fn (RecordedRequest $req) => match (true) {
            str_ends_with($req->path, '/results') => self::json(200, [
                'current_page' => (int) (preg_match('/page=(\d+)/', $req->query, $m) ? $m[1] : 1),
                'last_page' => 2,
                'data' => [['foglio' => '1', 'particella' => '2', 'subalterno' => str_contains($req->query, 'page=2') ? '2' : '1', 'rendita' => 10.5]],
            ]),
            default => self::json(200, ['id' => 6, 'type' => 'LIST-ADDRESSES', 'status' => 'SUCCESS', 'result' => ['has_soppressi' => false, 'immobili' => []]]),
        });

        $units = iterator_to_array($this->client($http)->scanner->units(6, ['per_page' => 1]), false);

        self::assertSame(['1', '2'], array_map(static fn ($u) => $u->getSubalterno(), $units));
    }

    #[Test]
    public function download_accetta_il_modello(): void
    {
        $http = self::fake(fn () => new \Nyholm\Psr7\Response(200, ['Content-Type' => 'application/pdf'], '%PDF-1.4 prova'));
        $request = ScannerRequest::fromArray(['id' => 1, 'status' => 'SUCCESS', 'result' => ['pdf_path' => 'https://api.dokicasa.it/api/visure/x']]);
        $target = tempnam(sys_get_temp_dir(), 'dk');

        $this->client($http)->scanner->downloadDocument($request, $target);

        self::assertSame('%PDF-1.4 prova', file_get_contents((string) $target));
        self::assertSame('/api/visure/x', $http->last()->path);
        @unlink((string) $target);
    }

    #[Test]
    public function units_preferisce_results_che_ha_i_proprietari(): void
    {
        $http = self::fake(fn (RecordedRequest $req) => str_ends_with($req->path, '/results')
            ? self::json(200, ['current_page' => 1, 'last_page' => 1, 'data' => [['subalterno' => '1', 'immobile' => ['soggetti' => [['denominazione' => 'MARIO ROSSI', 'nome' => 'MARIO', 'cognome' => 'ROSSI', 'pivot' => ['quota' => '1/1']]]]]]])
            : self::json(200, []));
        $request = ScannerRequest::fromArray(['id' => 8, 'status' => 'SUCCESS', 'result' => ['immobili' => [['subalterno' => '1']]]]);

        $units = iterator_to_array($this->client($http)->scanner->units($request), false);

        self::assertCount(1, $units);
        self::assertSame('1/1', $units[0]->getOwners()[0]->getQuota(), 'i proprietari arrivano da /results');
        self::assertSame('MARIO ROSSI', $units[0]->getOwners()[0]->getNomeCognome());
    }
}
