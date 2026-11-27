<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Unit;

use Dokicasa\DokicasaClient;
use Dokicasa\Exception\DokicasaException;
use Dokicasa\Tests\Support\RecordedRequest;
use Dokicasa\Tests\Support\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class ResourcesTest extends TestCase
{
    #[Test]
    public function censusCreateAddSwitchListGet(): void
    {
        $http = self::fake(fn () => self::json(200, ['data' => [], 'scanner_request_id' => 100]));
        $dk = $this->client($http, ['retry' => false]);
        $dk->census->create();
        $dk->census->create('MULTI_ADDRESS');
        $dk->census->addAddress(100, ['indirizzo' => 'Via Roma', 'comune' => 'Torino', 'provincia' => 'TO', 'address_value' => '1##Via Roma', 'numero_civico' => '10']);
        $dk->census->switchToOwners(5);
        $dk->census->list(['text' => 'Roma', 'page' => 2]);
        $dk->census->get(5);

        self::assertSame(['POST', '/api/scanner/bulk-list-addresses', '{}'], [$http->call(0)->method, $http->call(0)->path, $http->call(0)->rawBody]);
        self::assertSame(['search_mode' => 'MULTI_ADDRESS'], $http->call(1)->body);
        self::assertSame('/api/scanner/list-addresses', $http->call(2)->path);
        self::assertSame(100, self::dig($http->call(2)->body, 'scanner_request_parent_id'));
        self::assertSame('F', self::dig($http->call(2)->body, 'search_catasto_type'));
        self::assertSame(['PATCH', '/api/scanner-request/5', ['search_mode' => 'PROPERTY_OWNERS']], [$http->call(3)->method, $http->call(3)->path, $http->call(3)->body]);
        self::assertSame('page=2&filter[text]=Roma', $http->call(4)->query);
        self::assertSame(['GET', '/api/bulk-list-addresses/5'], [$http->call(5)->method, $http->call(5)->path]);
    }

    #[Test]
    public function censusFindAddressesAndWait(): void
    {
        $http = self::fake(fn (RecordedRequest $r) => $r->method === 'POST'
            ? self::json(201, ['scanner_request_id' => 9, 'status' => 'ENQUEUED'])
            : self::json(200, ['id' => 9, 'status' => 'SUCCESS', 'percentage' => 100, 'result' => ['addresses' => ['1##Via Roma' => 'VIA ROMA']]]));
        $dk = $this->client($http);
        $r = $dk->census->findAddresses(['indirizzo' => 'Via Roma', 'comune' => 'Torino', 'provincia' => 'TO']);
        self::assertSame(['1##Via Roma' => 'VIA ROMA'], self::dig($r, 'result', 'addresses'));
        self::assertSame(['indirizzo' => 'Via Roma', 'comune' => 'Torino', 'provincia' => 'TO', 'search_catasto_type' => 'F'], $http->call(0)->body);
        self::assertSame('SUCCESS', $dk->census->wait(9)['status']);
    }

    /**
     * @return iterable<string, array{\Closure(DokicasaClient): mixed, string, string, mixed}>
     */
    public static function monitorings(): iterable
    {
        yield 'ids' => [fn (DokicasaClient $dk) => $dk->monitorings->ids(), 'GET', '/api/users/me/monitorings-ids', null];
        yield 'get' => [fn (DokicasaClient $dk) => $dk->monitorings->get(3), 'GET', '/api/user-monitorings/3', null];
        yield 'delete' => [fn (DokicasaClient $dk) => $dk->monitorings->delete(3), 'DELETE', '/api/user-monitorings/3', null];
        yield 'renew' => [fn (DokicasaClient $dk) => $dk->monitorings->renew(3), 'POST', '/api/user-monitorings/3/renew', '{}'];
        yield 'setNote' => [fn (DokicasaClient $dk) => $dk->monitorings->setNote(3, 'Cliente'), 'PATCH', '/api/user-monitorings/3/note', '{"note":"Cliente"}'];
        yield 'setWebhook' => [fn (DokicasaClient $dk) => $dk->monitorings->setWebhook(3, 'https://x.it/h'), 'PATCH', '/api/user-monitorings/3/webhook', '{"webhook_url":"https://x.it/h"}'];
        yield 'setWebhook null' => [fn (DokicasaClient $dk) => $dk->monitorings->setWebhook(3, null), 'PATCH', '/api/user-monitorings/3/webhook', '{"webhook_url":null}'];
        yield 'reactivateAll' => [fn (DokicasaClient $dk) => $dk->monitorings->reactivateAll(), 'POST', '/api/users/me/user-monitorings/reactivate-all', '{}'];
        yield 'fromCatasto' => [
            fn (DokicasaClient $dk) => $dk->monitorings->fromCatasto(['foglio' => '1', 'particella' => '2', 'comune' => 'Roma', 'provincia' => 'RM']),
            'POST',
            '/api/monitoring/from-catasto',
            '{"foglio":"1","particella":"2","comune":"Roma","provincia":"RM"}',
        ];
    }

    /**
     * @param \Closure(DokicasaClient): mixed $call
     */
    #[Test]
    #[DataProvider('monitorings')]
    public function everyMonitoringEndpoint(\Closure $call, string $method, string $path, ?string $body): void
    {
        $http = self::fake(fn () => self::json(200, []));
        $call($this->client($http, ['retry' => false]));
        self::assertSame([$method, $path], [$http->last()->method, $http->last()->path]);
        if ($body !== null) {
            self::assertSame($body, $http->last()->rawBody);
        }
    }

    #[Test]
    public function monitoringListFiltersAsFilterBrackets(): void
    {
        $http = self::fake(fn () => self::json(200, ['data' => []]));
        $this->client($http)->monitorings->list(['page' => 3, 'sort_ends_at' => 'asc', 'status' => 'ACTIVE', 'change_owner' => true]);
        self::assertSame('page=3&sort_ends_at=asc&filter[status]=ACTIVE&filter[change_owner]=1', $http->last()->query);

        $this->client($http)->monitorings->list(['page' => 2, 'type' => 'SOGGETTO', 'text' => 'Rossi']);
        self::assertSame('page=2&filter[type]=SOGGETTO&filter[text]=Rossi', $http->last()->query);
    }

    /**
     * @return iterable<string, array{\Closure(DokicasaClient): mixed, string}>
     */
    public static function reads(): iterable
    {
        yield 'wallet' => [fn (DokicasaClient $dk) => $dk->account->wallet(), '/api/users/me/wallet'];
        yield 'credits' => [fn (DokicasaClient $dk) => $dk->account->credits(), '/api/users/me/credits'];
        yield 'overview' => [fn (DokicasaClient $dk) => $dk->account->overview(), '/api/users/me/overview'];
        yield 'health' => [fn (DokicasaClient $dk) => $dk->system->health(), '/api/scanner/health'];
        yield 'heartbeat' => [fn (DokicasaClient $dk) => $dk->system->heartbeat(), '/api/sister-heartbeat'];
        yield 'services' => [fn (DokicasaClient $dk) => $dk->system->services(), '/api/list-services'];
    }

    /**
     * @param \Closure(DokicasaClient): mixed $call
     */
    #[Test]
    #[DataProvider('reads')]
    public function accountAndSystemReads(\Closure $call, string $path): void
    {
        $http = self::fake(fn () => self::json(200, []));
        $call($this->client($http));
        self::assertSame(['GET', $path], [$http->last()->method, $http->last()->path]);
    }

    #[Test]
    public function walletTransactionsArePaginated(): void
    {
        $http = self::fake(fn () => self::json(200, ['data' => []]));
        $this->client($http)->account->walletTransactions(['page' => 2, 'per_page' => 50]);
        self::assertSame(['/api/users/me/wallet-transactions', 'page=2&per_page=50'], [$http->last()->path, $http->last()->query]);
    }

    #[Test]
    public function isMarketScannerDisabledReadsTheFlag(): void
    {
        self::assertTrue($this->client(self::fake(fn () => self::json(200, ['market_scanner_disabled' => true])))->system->isMarketScannerDisabled());
        self::assertFalse($this->client(self::fake(fn () => self::json(200, [])))->system->isMarketScannerDisabled());
    }

    #[Test]
    public function scalarAndEmptyResponsesBecomeArrays(): void
    {
        $replies = [self::json(200, null), self::json(200, [1, 2, 3]), new \Nyholm\Psr7\Response(200, [], 'ok')];
        $http = self::fake(function () use (&$replies) {
            return array_shift($replies) ?? throw new \LogicException('finite');
        });
        $dk = $this->client($http);
        self::assertSame([], $dk->scanner->delete(1));
        self::assertSame([1, 2, 3], $dk->monitorings->ids());
        self::assertSame(['value' => 'ok'], $dk->account->wallet());
    }

    #[Test]
    public function actingUserHeaderOnEveryCallAndAsLeavesTheOriginalAlone(): void
    {
        $http = self::fake(fn () => self::json(200, []));
        $dk = $this->client($http);
        $dk->as(['source' => 'wikicasa', 'id' => 98765])->account->wallet();
        $dk->account->wallet();
        $dk->as('email:x@y.it')->scanner->status(1);
        self::assertSame('wikicasa:98765', $http->call(0)->header('X-Dokicasa-User'));
        self::assertNull($http->call(1)->header('X-Dokicasa-User'));
        self::assertSame('email:x@y.it', $http->call(2)->header('X-Dokicasa-User'));

        $this->client($http, ['actingUser' => ['email' => 'a@b.it'], 'actingUserHeader' => 'X-Partner-User'])->account->wallet();
        self::assertSame('email:a@b.it', $http->last()->header('X-Partner-User'));
    }

    #[Test]
    public function downloadDocumentWithoutPdfPathExplainsWhatIsMissing(): void
    {
        $this->expectException(DokicasaException::class);
        $this->expectExceptionMessage('pdf_path');
        $this->client(self::fake(fn () => self::json(200, [])))->scanner->downloadDocument(['id' => 1, 'status' => 'SUCCESS', 'result' => []]);
    }
}
