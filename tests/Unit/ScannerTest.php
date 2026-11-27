<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Unit;

use Dokicasa\CancellationToken;
use Dokicasa\DokicasaClient;
use Dokicasa\Exception\AbortException;
use Dokicasa\Exception\DokicasaException;
use Dokicasa\Exception\NotFoundException;
use Dokicasa\Exception\ScanFailedException;
use Dokicasa\Exception\ServiceUnavailableException;
use Dokicasa\Exception\TimeoutException;
use Dokicasa\ScanType;
use Dokicasa\Tests\Support\FakeHttpClient;
use Dokicasa\Tests\Support\RecordedRequest;
use Dokicasa\Tests\Support\TestCase;
use PHPUnit\Framework\Attributes\Test;

final class ScannerTest extends TestCase
{
    private const VISURA = ['foglio' => '12', 'particella' => '345', 'comune' => 'Roma', 'provincia' => 'RM', 'tipo_visura' => 'ANALITICA'];

    /**
     * Server finto: la ricerca passa per gli stati in $steps, poi resta sull'ultimo.
     *
     * @param list<array{status: string, percentage: int}> $steps
     * @param array<string, mixed> $final
     */
    private static function scanServer(array $steps, array $final = []): FakeHttpClient
    {
        $i = 0;

        return self::fake(function (RecordedRequest $req) use (&$i, $steps, $final) {
            if ($req->method === 'POST' && str_starts_with($req->path, '/api/scanner/')) {
                return self::json(201, ['status' => 'ENQUEUED', 'scanner_request_id' => 42, 'type' => 'VISURA-CATASTO', 'polling_url' => '/api/scanner-request/42/status']);
            }
            if ($req->path === '/api/scanner-request/42/status') {
                $step = $steps[min($i++, count($steps) - 1)];

                return self::json(200, ['id' => 42] + $step);
            }
            if ($req->path === '/api/scanner-request/42') {
                $last = $steps[count($steps) - 1];

                return self::json(200, $final + ['id' => 42, 'type' => 'VISURA-CATASTO'] + $last + ['result' => ['pdf_path' => 'https://api.dokicasa.it/api/visura-catasto/42']]);
            }

            return self::json(404, ['message' => 'not found']);
        });
    }

    #[Test]
    public function runFollowsProgressAndReturnsTheFullRequest(): void
    {
        $http = self::scanServer([
            ['status' => 'ENQUEUED', 'percentage' => 0],
            ['status' => 'SCANNING', 'percentage' => 40],
            ['status' => 'SCANNING', 'percentage' => 40],
            ['status' => 'SUCCESS', 'percentage' => 100],
        ]);
        $progress = [];
        $res = $this->client($http)->scanner->run(ScanType::VisuraCatasto, self::VISURA, [
            'onProgress' => function (array $p) use (&$progress): void {
                $progress[] = "{$p['status']}:{$p['percentage']}:{$p['source']}";
            },
        ]);

        self::assertSame('SUCCESS', $res['status']);
        self::assertSame('https://api.dokicasa.it/api/visura-catasto/42', self::dig($res, 'result', 'pdf_path'));
        // avanzamenti uguali consecutivi non si ripetono
        self::assertSame(['ENQUEUED:0:polling', 'SCANNING:40:polling', 'SUCCESS:100:polling'], $progress);
        $first = $http->call(0);
        self::assertSame(['POST', '/api/scanner/visura-catasto', self::VISURA], [$first->method, $first->path, $first->body]);
    }

    #[Test]
    public function pollingSlowsDownWithTheDefaults(): void
    {
        $http = self::scanServer(array_merge(array_fill(0, 8, ['status' => 'SCANNING', 'percentage' => 10]), [['status' => 'SUCCESS', 'percentage' => 100]]));
        $this->client($http, ['polling' => []])->scanner->wait(42);
        // 2000 ms, poi x1.5 fino a 15000
        self::assertSame([2000, 3000, 4500, 6750, 10125, 15000, 15000, 15000], $this->clock->sleeps);
    }

    #[Test]
    public function errorThrowsScanFailedWithTheRequest(): void
    {
        $http = self::scanServer([['status' => 'ERROR', 'percentage' => 100]], ['details' => 'TIMEOUT']);
        try {
            $this->client($http)->scanner->run('visura-catasto', self::VISURA);
            self::fail('serviva ScanFailedException');
        } catch (ScanFailedException $e) {
            self::assertSame('SCAN_FAILED', $e->getErrorCode());
            self::assertSame('TIMEOUT', $e->request['details']);
        }
    }

    #[Test]
    public function throwOnFailureFalseReturnsTheFailedRequest(): void
    {
        $http = self::scanServer([['status' => 'CANCELLED', 'percentage' => 100]]);
        $res = $this->client($http)->scanner->run('visura-catasto', self::VISURA, ['throwOnFailure' => false]);
        self::assertSame('CANCELLED', $res['status']);
    }

    #[Test]
    public function toleratesTransientErrorsWhileWaiting(): void
    {
        $n = 0;
        $http = self::fake(function (RecordedRequest $req) use (&$n) {
            if (str_ends_with($req->path, '/status') && ++$n <= 2) {
                return self::json(503, ['message' => 'riavvio']);
            }

            return self::json(200, ['id' => 9, 'status' => 'SUCCESS', 'percentage' => 100]);
        });
        self::assertSame('SUCCESS', $this->client($http, ['retry' => false])->scanner->wait(9)['status']);
    }

    #[Test]
    public function givesUpAfterTooManyConsecutiveErrors(): void
    {
        $http = self::fake(fn () => self::json(503, ['message' => 'giu']));
        try {
            $this->client($http, ['retry' => false])->scanner->wait(9, ['maxConsecutiveErrors' => 3]);
            self::fail('serviva ServiceUnavailableException');
        } catch (ServiceUnavailableException) {
            self::assertCount(3, $http->calls);
        }
    }

    #[Test]
    public function definitive4xxStopsImmediately(): void
    {
        $http = self::fake(fn () => self::json(404, ['message' => 'No query results']));
        try {
            $this->client($http)->scanner->wait(9);
            self::fail('serviva NotFoundException');
        } catch (NotFoundException) {
            self::assertCount(1, $http->calls);
        }
    }

    #[Test]
    public function waitTimeout(): void
    {
        $http = self::fake(fn () => self::json(200, ['id' => 9, 'status' => 'SCANNING', 'percentage' => 10]));
        try {
            $this->client($http)->scanner->wait(9, ['timeoutMs' => 30_000]);
            self::fail('serviva TimeoutException');
        } catch (TimeoutException $e) {
            self::assertSame('TIMEOUT', $e->getErrorCode());
            self::assertStringContainsString('#9', $e->getMessage());
        }
        // si ferma esattamente alla scadenza, senza dormire oltre
        self::assertSame(30_000.0, $this->clock->elapsed());
    }

    #[Test]
    public function cancellationTokenStopsTheWait(): void
    {
        $http = self::fake(fn () => self::json(200, ['id' => 9, 'status' => 'SCANNING', 'percentage' => 10]));
        $token = new CancellationToken();
        $this->clock->onSleep = function () use ($token): void {
            if ($this->clock->elapsed() >= 5000) {
                $token->cancel('utente uscito');
            }
        };
        try {
            $this->client($http)->scanner->wait(9, ['cancellation' => $token]);
            self::fail('serviva AbortException');
        } catch (AbortException $e) {
            self::assertSame('utente uscito', $e->getMessage());
        }
        self::assertLessThan(6000, $this->clock->elapsed());
    }

    #[Test]
    public function cancellationTokenWithExternalCheck(): void
    {
        $http = self::fake(fn () => self::json(200, ['id' => 9, 'status' => 'SCANNING', 'percentage' => 10]));
        $calls = 0;
        $token = new CancellationToken(function () use (&$calls): bool {
            return ++$calls > 3;
        });
        $this->expectException(AbortException::class);
        $this->client($http)->scanner->wait(9, ['cancellation' => $token]);
    }

    #[Test]
    public function onProgressReturningFalseCancels(): void
    {
        $http = self::fake(fn () => self::json(200, ['id' => 9, 'status' => 'SCANNING', 'percentage' => 10]));
        $this->expectException(AbortException::class);
        $this->client($http)->scanner->wait(9, ['onProgress' => fn () => false]);
    }

    #[Test]
    public function checkHealthServiceDownLaunchesNothing(): void
    {
        $healths = [
            ['status' => 'down', 'accepting_requests' => true, 'types' => ['VISURA-CATASTO' => ['status' => 'down', 'reason' => 'Sister fermo']]],
            ['status' => 'ok', 'accepting_requests' => true, 'maintenance' => ['scanner_blocked' => true]],
            ['status' => 'degraded', 'accepting_requests' => false],
        ];
        $messages = [];
        foreach ($healths as $health) {
            $http = self::fake(fn (RecordedRequest $r) => $r->path === '/api/scanner/health' ? self::json(200, $health) : self::json(201, ['scanner_request_id' => 1]));
            try {
                $this->client($http)->scanner->create('visura-catasto', self::VISURA, ['checkHealth' => true]);
                self::fail('serviva ServiceUnavailableException');
            } catch (ServiceUnavailableException $e) {
                self::assertSame('SERVICE_DOWN', $e->getErrorCode());
                $messages[] = $e->getMessage();
            }
            self::assertCount(0, $http->byMethod('POST'));
        }
        self::assertSame('Servizio non disponibile per visura-catasto: Sister fermo', $messages[0]);
    }

    #[Test]
    public function checkHealthOkLaunchesWithAlias(): void
    {
        $http = self::fake(fn (RecordedRequest $r) => $r->path === '/api/scanner/health'
            ? self::json(200, ['status' => 'ok', 'accepting_requests' => true, 'types' => ['LIST-ADDRESSES' => ['status' => 'ok']]])
            : self::json(201, ['scanner_request_id' => 1]));
        self::assertSame(1, $this->client($http)->census->create(null, ['checkHealth' => true])['scanner_request_id']);
        self::assertCount(1, $http->byMethod('POST'));
    }

    #[Test]
    public function iterateResultsWalksEveryPage(): void
    {
        $http = self::fake(function (RecordedRequest $req) {
            $page = (int) $req->queryParam('page');

            return self::json(200, ['data' => [['n' => $page * 10 + 1], ['n' => $page * 10 + 2]], 'current_page' => $page, 'last_page' => 3, 'total' => 6]);
        });
        $rows = [];
        foreach ($this->client($http)->scanner->iterateResults(1) as $row) {
            $rows[] = self::dig($row, 'n');
        }
        self::assertSame([11, 12, 21, 22, 31, 32], $rows);
    }

    /**
     * @return iterable<string, array{\Closure(DokicasaClient): mixed, string, string}>
     */
    public static function endpoints(): iterable
    {
        yield 'get' => [fn (DokicasaClient $dk) => $dk->scanner->get(7), 'GET', '/api/scanner-request/7'];
        yield 'status' => [fn (DokicasaClient $dk) => $dk->scanner->status(7), 'GET', '/api/scanner-request/7/status'];
        yield 'filters' => [fn (DokicasaClient $dk) => $dk->scanner->filters(7), 'GET', '/api/scanner-request/7/filters'];
        yield 'children' => [fn (DokicasaClient $dk) => $dk->scanner->children(7), 'GET', '/api/scanner-request/7/children'];
        yield 'documents' => [fn (DokicasaClient $dk) => $dk->scanner->documents(7, ['type' => 'VISURA']), 'GET', '/api/scanner-request/7/documents'];
        yield 'update' => [fn (DokicasaClient $dk) => $dk->scanner->update(7, ['search_mode' => 'PROPERTY_OWNERS']), 'PATCH', '/api/scanner-request/7'];
        yield 'delete' => [fn (DokicasaClient $dk) => $dk->scanner->delete(7), 'DELETE', '/api/scanner-request/7'];
        yield 'retry' => [fn (DokicasaClient $dk) => $dk->scanner->retry(7), 'POST', '/api/scanner-request/7/retry'];
        yield 'exportXls' => [fn (DokicasaClient $dk) => $dk->scanner->exportXls(7, ['comune' => ['Roma']]), 'POST', '/api/scanner-request/7/export-xls'];
        yield 'exportXlsParticelle' => [fn (DokicasaClient $dk) => $dk->scanner->exportXlsParticelle(7), 'POST', '/api/scanner-request/7/export-xls-particelle'];
        yield 'monitor' => [fn (DokicasaClient $dk) => $dk->scanner->monitor(7, ['models' => []]), 'POST', '/api/scanner-request/7/monitor'];
        yield 'saveToDatabase' => [fn (DokicasaClient $dk) => $dk->scanner->saveToDatabase(7, [['model_name' => 'IMMOBILE', 'model_id' => 1]]), 'POST', '/api/scanner-request/7/saving-database'];
    }

    /**
     * @param \Closure(DokicasaClient): mixed $call
     */
    #[Test]
    #[\PHPUnit\Framework\Attributes\DataProvider('endpoints')]
    public function everyScannerEndpoint(\Closure $call, string $method, string $path): void
    {
        $http = self::fake(fn () => self::json(200, []));
        $call($this->client($http, ['retry' => false]));
        self::assertSame([$method, $path], [$http->last()->method, $http->last()->path]);
    }

    #[Test]
    public function paidPostsAreNeverRetriedAndBodiesAreRight(): void
    {
        $http = self::fake(fn () => self::json(503, []));
        $dk = $this->client($http);
        foreach ([
            fn () => $dk->scanner->retry(7),
            fn () => $dk->scanner->exportXls(7),
            fn () => $dk->scanner->monitor(7, ['models' => []]),
            fn () => $dk->scanner->saveToDatabase(7, []),
            fn () => $dk->monitorings->renew(1),
            fn () => $dk->monitorings->fromCatasto(['foglio' => '1', 'particella' => '2', 'comune' => 'Roma', 'provincia' => 'RM']),
        ] as $i => $call) {
            try {
                $call();
            } catch (ServiceUnavailableException) {
            }
            self::assertCount($i + 1, $http->calls);
        }
        self::assertSame('{"models":[]}', $http->call(2)->rawBody);
        self::assertSame('{"models":[]}', $http->call(3)->rawBody);
    }

    #[Test]
    public function documentsPassesTheTypeFilter(): void
    {
        $http = self::fake(fn () => self::json(200, []));
        $this->client($http)->scanner->documents(7, ['type' => 'VISURA']);
        self::assertSame('type=VISURA', $http->last()->query);
    }

    #[Test]
    public function runWithoutAnIdIsAClearError(): void
    {
        $http = self::fake(fn () => self::json(201, ['status' => 'ENQUEUED']));
        $this->expectException(DokicasaException::class);
        $this->expectExceptionMessage('scanner_request_id');
        $this->client($http)->scanner->run('catasto', []);
    }
}
