<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Unit;

use Dokicasa\Exception\TimeoutException;
use Dokicasa\OwnersLookup;
use Dokicasa\OwnersLookupStatus;
use Dokicasa\ScanType;
use Dokicasa\Tests\Support\FakeHttpClient;
use Dokicasa\Tests\Support\RecordedRequest;
use Dokicasa\Tests\Support\TestCase;
use Dokicasa\Webhook;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class OwnersLookupTest extends TestCase
{
    private const ADDRESS = ['comune' => 'Roma', 'provincia' => 'RM', 'address_value' => 'VIA ROMA', 'numero_civico' => '10'];

    private const DONE = ['status' => 'DONE', 'units_total' => 19, 'done' => 15, 'reused' => 3, 'failed' => 1, 'running' => 0, 'max_units' => 50, 'error' => null, 'completed_at' => '2026-12-01T15:02:11+01:00'];

    /**
     * Server finto: la ricerca va a SUCCESS dopo $scanSteps controlli di stato; la richiesta
     * completa porta, a ogni lettura, il successivo owners_lookup di $owners (poi resta sull'ultimo).
     * Con $owners = null la richiesta non ha owners_lookup (ricerca senza with_owners).
     *
     * @param list<array<string, mixed>>|null $owners
     */
    private static function ownersServer(?array $owners, int $scanSteps = 2): FakeHttpClient
    {
        $s = 0;
        $g = 0;

        return self::fake(function (RecordedRequest $req) use (&$s, &$g, $owners, $scanSteps) {
            if ($req->method === 'POST') {
                return self::json(201, ['status' => 'ENQUEUED', 'scanner_request_id' => 42]);
            }
            if ($req->path === '/api/scanner-request/42/status') {
                return self::json(200, ++$s >= $scanSteps ? ['id' => 42, 'status' => 'SUCCESS', 'percentage' => 100] : ['id' => 42, 'status' => 'SCANNING', 'percentage' => 50]);
            }
            if ($req->path === '/api/scanner-request/42') {
                $request = ['id' => 42, 'status' => 'SUCCESS', 'percentage' => 100];
                if ($owners !== null) {
                    $request['owners_lookup'] = $owners[min($g++, count($owners) - 1)];
                }

                return self::json(200, $request);
            }

            return self::json(404, ['message' => 'not found']);
        });
    }

    #[Test]
    public function paramsAreSentAsIs(): void
    {
        $http = self::ownersServer([self::DONE]);
        $dk = $this->client($http);
        $dk->scanner->run(ScanType::ListAddresses, self::ADDRESS + ['with_owners' => true, 'owners_max_units' => 120]);
        $dk->scanner->create('catasto', ['comune' => 'Roma', 'foglio' => '1', 'particella' => '2', 'with_owners' => true]);

        $posts = $http->byMethod('POST');
        self::assertSame('/api/scanner/list-addresses', $posts[0]->path);
        self::assertSame(true, self::dig($posts[0]->body, 'with_owners'));
        self::assertSame(120, self::dig($posts[0]->body, 'owners_max_units'));
        self::assertSame('/api/scanner/catasto', $posts[1]->path);
        self::assertSame(true, self::dig($posts[1]->body, 'with_owners'));
    }

    #[Test]
    public function waitContinuesAfterSuccessUntilDone(): void
    {
        $http = self::ownersServer([['status' => 'PENDING'], ['status' => 'RUNNING', 'done' => 4, 'running' => 15], ['status' => 'RUNNING', 'done' => 4, 'running' => 15], self::DONE]);
        $progress = [];
        $res = $this->client($http)->scanner->run('list-addresses', self::ADDRESS + ['with_owners' => true], [
            'onProgress' => function (array $p) use (&$progress): void {
                $ownersStatus = self::dig($p, 'owners_lookup', 'status');
                $progress[] = $p['status'] . (is_string($ownersStatus) ? '/' . $ownersStatus : '');
            },
        ]);

        self::assertSame('DONE', self::dig($res, 'owners_lookup', 'status'));
        // stati uguali consecutivi non si ripetono, neanche per i proprietari
        self::assertSame(['SCANNING', 'SUCCESS', 'SUCCESS/RUNNING', 'SUCCESS/DONE'], $progress);
        // stesso polling che rallenta: 2 s (scansione), poi 3, 4.5, 6.75 s per i proprietari
        self::assertSame([2000, 3000, 4500, 6750], $this->clock->sleeps);

        $owners = $this->client($http)->scanner->ownersLookup($res);
        self::assertInstanceOf(OwnersLookup::class, $owners);
        self::assertTrue($owners->isDone());
        self::assertSame([19, 15, 3, 1, 0, 50], [$owners->unitsTotal, $owners->done, $owners->reused, $owners->failed, $owners->running, $owners->maxUnits]);
        self::assertSame('2026-12-01T15:02:11+01:00', $owners->completedAt);
        self::assertSame(OwnersLookupStatus::Done, $owners->statusEnum());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function otherFinalStatuses(): iterable
    {
        yield 'TOO_MANY_UNITS' => ['TOO_MANY_UNITS'];
        yield 'INSUFFICIENT_FUNDS' => ['INSUFFICIENT_FUNDS'];
        yield 'NO_UNITS' => ['NO_UNITS'];
    }

    #[Test]
    #[DataProvider('otherFinalStatuses')]
    public function waitStopsOnTheOtherFinalStatusesWithoutThrowing(string $status): void
    {
        $error = $status === 'NO_UNITS' ? null : 'motivo';
        $http = self::ownersServer([['status' => 'PENDING'], ['status' => $status, 'error' => $error]]);
        $res = $this->client($http)->scanner->wait(42);

        self::assertSame('SUCCESS', $res['status']);
        $owners = OwnersLookup::from($res);
        self::assertNotNull($owners);
        self::assertTrue($owners->isFinal());
        self::assertFalse($owners->isDone());
        self::assertSame($status, $owners->status);
        self::assertSame($error, $owners->error);
        self::assertSame($status !== 'NO_UNITS', $owners->isRejected());
        // una lettura a SUCCESS (PENDING), una con lo stato finale, poi basta
        self::assertCount(2, array_filter($http->calls, fn (RecordedRequest $c) => $c->path === '/api/scanner-request/42'));
    }

    #[Test]
    public function waitForOwnersFalseResolvesAtSuccess(): void
    {
        $http = self::ownersServer([['status' => 'PENDING'], self::DONE]);
        $res = $this->client($http)->scanner->run('list-addresses', self::ADDRESS + ['with_owners' => true], ['waitForOwners' => false]);

        self::assertSame('PENDING', self::dig($res, 'owners_lookup', 'status'));
        self::assertSame([2000], $this->clock->sleeps);
    }

    #[Test]
    public function nothingChangesWithoutWithOwners(): void
    {
        $http = self::ownersServer(null);
        $res = $this->client($http)->scanner->run('list-addresses', self::ADDRESS);

        self::assertSame(['id' => 42, 'status' => 'SUCCESS', 'percentage' => 100], $res);
        self::assertNull($this->client($http)->scanner->ownersLookup($res));
        // POST, 2 controlli di stato, 1 lettura della richiesta: come prima
        self::assertSame(['POST', 'GET', 'GET', 'GET'], array_map(fn (RecordedRequest $c) => $c->method, $http->calls));
        self::assertSame([2000], $this->clock->sleeps);
    }

    #[Test]
    public function runWithOwnersWaitsEvenIfOwnersLookupIsNotThereYet(): void
    {
        $n = 0;
        $http = self::fake(function (RecordedRequest $req) use (&$n) {
            if ($req->method === 'POST') {
                return self::json(201, ['scanner_request_id' => 42]);
            }
            if (str_ends_with($req->path, '/status')) {
                return self::json(200, ['id' => 42, 'status' => 'SUCCESS', 'percentage' => 100]);
            }

            return self::json(200, ['id' => 42, 'status' => 'SUCCESS'] + (++$n >= 3 ? ['owners_lookup' => self::DONE] : []));
        });
        $res = $this->client($http)->scanner->run('catasto', ['comune' => 'Roma', 'with_owners' => true]);
        self::assertSame('DONE', self::dig($res, 'owners_lookup', 'status'));
        self::assertSame(3, $n);
    }

    #[Test]
    public function timeoutWhileOwnersAreRunning(): void
    {
        $http = self::ownersServer([['status' => 'RUNNING', 'done' => 1]]);
        try {
            $this->client($http)->scanner->wait(42, ['timeoutMs' => 30_000]);
            self::fail('serviva TimeoutException');
        } catch (TimeoutException $e) {
            self::assertSame('TIMEOUT', $e->getErrorCode());
            self::assertStringContainsString('proprietari', $e->getMessage());
            self::assertStringContainsString('#42', $e->getMessage());
        }
        self::assertSame(30_000.0, $this->clock->elapsed());
    }

    #[Test]
    public function transientErrorsWhileWaitingForOwnersAreTolerated(): void
    {
        $g = 0;
        $http = self::fake(function (RecordedRequest $req) use (&$g) {
            if (str_ends_with($req->path, '/status')) {
                return self::json(200, ['id' => 42, 'status' => 'SUCCESS', 'percentage' => 100]);
            }
            $g++;
            if ($g === 1) {
                return self::json(200, ['id' => 42, 'status' => 'SUCCESS', 'owners_lookup' => ['status' => 'PENDING']]);
            }
            if ($g === 2) {
                return self::json(503, ['message' => 'riavvio']);
            }

            return self::json(200, ['id' => 42, 'status' => 'SUCCESS', 'owners_lookup' => self::DONE]);
        });
        $res = $this->client($http, ['retry' => false])->scanner->wait(42);
        self::assertSame('DONE', self::dig($res, 'owners_lookup', 'status'));
    }

    #[Test]
    public function unitsWithOwnersAndOwnersOf(): void
    {
        $http = self::fake(function (RecordedRequest $req) {
            $page = (int) $req->queryParam('page');
            $rows = $page === 1
                ? [['id' => 1, 'immobile' => ['id' => 10, 'soggetti' => [['id' => 100, 'nome' => 'MARIO ROSSI'], ['id' => 101, 'nome' => 'ANNA BIANCHI']]]]]
                : [['id' => 2, 'immobile' => ['id' => 20]]];

            return self::json(200, ['data' => $rows, 'current_page' => $page, 'last_page' => 2, 'total' => 2, 'owners_lookup' => self::DONE]);
        });
        $dk = $this->client($http);

        $units = iterator_to_array($dk->scanner->unitsWithOwners(42), false);
        self::assertCount(2, $units);
        self::assertSame(['MARIO ROSSI', 'ANNA BIANCHI'], array_column($units[0]['owners'], 'nome'));
        self::assertSame([], $units[1]['owners']);
        self::assertSame(2, $units[1]['unit']['id']);

        // dalla pagina dei risultati si legge owners_lookup al primo livello
        self::assertTrue($dk->scanner->ownersLookup($dk->scanner->results(42))?->isDone());
        // ownersOf accetta anche l'immobile stesso
        self::assertCount(1, $dk->scanner->ownersOf(['soggetti' => [['id' => 1]]]));
        self::assertSame([], $dk->scanner->ownersOf([]));
    }

    #[Test]
    public function webhookLegacyShape(): void
    {
        $payload = ['scanner_request' => ['id' => 42, 'status' => 'SUCCESS']];
        self::assertSame(Webhook::EVENT_SCANNER_COMPLETED, Webhook::eventType($payload));
        self::assertFalse(Webhook::expectsOwnersWebhook($payload));
        self::assertFalse(Webhook::isOwnersLookupCompleted($payload));
        self::assertNull(Webhook::ownersLookup($payload));
        self::assertSame(42, self::dig(Webhook::scannerRequest($payload), 'id'));
        self::assertNull(Webhook::eventType(['foo' => 'bar']));
    }

    #[Test]
    public function webhookFirstShapeWithOwners(): void
    {
        $payload = [
            'event' => 'scanner_completed',
            'scanner_request' => ['id' => 123, 'status' => 'SUCCESS', 'owners_lookup' => ['status' => 'PENDING']],
            'next_webhook' => ['event' => 'owners_lookup_completed', 'message' => '...', 'status_url' => 'https://api.dokicasa.it/api/scanner-request/123', 'results_url' => 'https://api.dokicasa.it/api/scanner-request/123/results'],
        ];
        self::assertSame(Webhook::EVENT_SCANNER_COMPLETED, Webhook::eventType($payload));
        self::assertTrue(Webhook::expectsOwnersWebhook($payload));
        self::assertFalse(Webhook::isOwnersLookupCompleted($payload));
        self::assertSame(OwnersLookup::PENDING, Webhook::ownersLookup($payload)?->status);

        // anche senza next_webhook basta owners_lookup non finale
        unset($payload['next_webhook']);
        self::assertTrue(Webhook::expectsOwnersWebhook($payload));
    }

    #[Test]
    public function webhookSecondShapeOwnersCompleted(): void
    {
        $payload = [
            'event' => 'owners_lookup_completed',
            'scanner_request' => ['id' => 123, 'status' => 'SUCCESS', 'owners_lookup' => self::DONE],
            'message' => 'Proprietari pronti: ...',
            'results_url' => 'https://api.dokicasa.it/api/scanner-request/123/results',
        ];
        self::assertSame(Webhook::EVENT_OWNERS_LOOKUP_COMPLETED, Webhook::eventType($payload));
        self::assertTrue(Webhook::isOwnersLookupCompleted($payload));
        self::assertFalse(Webhook::expectsOwnersWebhook($payload));
        self::assertSame(15, Webhook::ownersLookup($payload)?->done);
    }

    #[Test]
    public function webhookParseKeepsVerificationUnchanged(): void
    {
        $body = '{"event":"owners_lookup_completed","scanner_request":{"id":123,"owners_lookup":{"status":"DONE"}}}';
        $event = Webhook::parse($body, hash_hmac('sha256', $body, 'k'), 'k');
        self::assertTrue(Webhook::isOwnersLookupCompleted($event));
    }

    #[Test]
    public function ownersLookupFromAcceptsTheBareBlock(): void
    {
        self::assertSame('RUNNING', OwnersLookup::from(['status' => 'RUNNING', 'done' => 2])?->status);
        self::assertFalse(OwnersLookup::fromArray(['status' => 'RUNNING'])->isFinal());
        self::assertNull(OwnersLookup::from(['id' => 1, 'status' => 'SUCCESS']));
        self::assertTrue(OwnersLookupStatus::isFinalStatus('NO_UNITS'));
        self::assertFalse(OwnersLookupStatus::Pending->isFinal());
    }
}
