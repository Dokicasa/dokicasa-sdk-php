<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Unit;

use Dokicasa\CancellationToken;
use Dokicasa\DokicasaClient;
use Dokicasa\Exception\AbortException;
use Dokicasa\Exception\ConfigurationException;
use Dokicasa\Exception\NetworkException;
use Dokicasa\Exception\RateLimitException;
use Dokicasa\Exception\ServerException;
use Dokicasa\Exception\TimeoutException;
use Dokicasa\Tests\Support\RecordedRequest;
use Dokicasa\Tests\Support\TestCase;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

final class HttpTest extends TestCase
{
    #[Test]
    public function sendsBearerAcceptUserAgentAndLaravelQuery(): void
    {
        $http = self::fake(fn () => self::json(200, ['data' => [], 'current_page' => 1, 'last_page' => 1, 'total' => 0]));
        $this->client($http)->scanner->results(7, ['page' => 2, 'filters' => ['foglio' => ['12', '13'], 'categoria' => 'A/2'], 'include_soppressi' => true]);

        $call = $http->call(0);
        self::assertSame('Bearer tok', $call->header('Authorization'));
        self::assertSame('application/json', $call->header('Accept'));
        self::assertSame('dokicasa-php/' . DokicasaClient::VERSION, $call->header('User-Agent'));
        self::assertStringStartsWith('https://api.dokicasa.it/api/scanner-request/7/results?', $call->url);
        self::assertStringContainsString('filters[foglio][]=12&filters[foglio][]=13', $call->query);
        self::assertStringContainsString('filters[categoria]=A/2', $call->query);
        self::assertStringContainsString('include_soppressi=1', $call->query);
    }

    #[Test]
    public function callsGetTokenOnEveryRequest(): void
    {
        $n = 0;
        $http = self::fake(fn () => self::json(200, []));
        $dk = $this->client($http, ['apiKey' => null, 'getToken' => function () use (&$n): string {
            return 't' . ++$n;
        }]);
        $dk->account->wallet();
        $dk->account->wallet();
        self::assertSame(['Bearer t1', 'Bearer t2'], array_map(fn (RecordedRequest $c) => $c->header('Authorization'), $http->calls));
    }

    #[Test]
    public function getTokenReturningNothingSendsNoAuthorization(): void
    {
        $http = self::fake(fn () => self::json(200, []));
        $this->client($http, ['apiKey' => null, 'getToken' => fn () => null])->account->wallet();
        self::assertNull($http->call(0)->header('Authorization'));
    }

    #[Test]
    public function sandboxAndCustomBaseUrl(): void
    {
        $a = self::fake(fn () => self::json(200, []));
        $this->client($a, ['environment' => 'sandbox'])->account->wallet();
        self::assertSame('https://api-dev.dokicasa.it/api/users/me/wallet', $a->call(0)->url);

        $b = self::fake(fn () => self::json(200, []));
        $this->client($b, ['baseUrl' => 'http://localhost:8001/'])->account->wallet();
        self::assertSame('http://localhost:8001/api/users/me/wallet', $b->call(0)->url);
    }

    #[Test]
    public function apiKeyFromEnvironmentAndConfigurationErrors(): void
    {
        $previous = getenv('DOKICASA_API_KEY');
        putenv('DOKICASA_API_KEY=from-env');
        try {
            $http = self::fake(fn () => self::json(200, []));
            $this->client($http, ['apiKey' => null])->account->wallet();
            self::assertSame('Bearer from-env', $http->call(0)->header('Authorization'));

            putenv('DOKICASA_API_KEY');
            unset($_ENV['DOKICASA_API_KEY'], $_SERVER['DOKICASA_API_KEY']);
            try {
                $this->client($http, ['apiKey' => null]);
                self::fail('serviva un errore senza API key');
            } catch (ConfigurationException $e) {
                self::assertStringContainsString('API key', $e->getMessage());
            }
        } finally {
            putenv($previous === false ? 'DOKICASA_API_KEY' : 'DOKICASA_API_KEY=' . $previous);
        }

        $this->expectException(ConfigurationException::class);
        $this->expectExceptionMessage('Ambiente sconosciuto');
        $this->client(self::fake(fn () => self::json(200, [])), ['environment' => 'staging']);
    }

    #[Test]
    public function retriesReadsOn503ThenSucceeds(): void
    {
        $n = 0;
        $http = self::fake(function () use (&$n) {
            return ++$n < 3 ? self::json(503, ['message' => 'giu']) : self::json(200, ['wallet' => 10, 'real_wallet' => 10]);
        });
        self::assertSame(['wallet' => 10, 'real_wallet' => 10], $this->client($http)->account->wallet());
        self::assertCount(3, $http->calls);
    }

    #[Test]
    public function neverRetriesAPaidSearch(): void
    {
        $http = self::fake(fn () => self::json(502, ['message' => 'bad gateway']));
        try {
            $this->client($http)->scanner->create('catasto', ['foglio' => '1', 'particella' => '2', 'comune' => 'Roma', 'search_catasto_type' => 'F']);
            self::fail('serviva ServerException');
        } catch (ServerException $e) {
            self::assertSame(502, $e->status);
        }
        self::assertCount(1, $http->calls);
    }

    #[Test]
    public function retryMethodsAreConfigurableAndRetryTrueForcesAPost(): void
    {
        $n = 0;
        $http = self::fake(function () use (&$n) {
            return ++$n < 2 ? self::json(503, []) : self::json(200, ['ok' => true]);
        });
        self::assertSame(['ok' => true], $this->client($http)->http->post('/idempotente', [], ['retry' => true]));
        self::assertCount(2, $http->calls);

        $m = 0;
        $put = self::fake(function () use (&$m) {
            return ++$m < 2 ? self::json(503, []) : self::json(200, ['ok' => 1]);
        });
        $this->client($put, ['retry' => ['methods' => ['GET', 'PUT'], 'baseDelayMs' => 1, 'maxDelayMs' => 1]])->http->put('/x', ['a' => 1]);
        self::assertCount(2, $put->calls);
    }

    #[Test]
    public function honoursRetryAfterOn429ThenThrowsRateLimit(): void
    {
        $http = self::fake(fn () => self::json(429, ['error' => 'Too Many'], ['Retry-After' => '2']));
        try {
            $this->client($http, ['retry' => ['baseDelayMs' => 1, 'maxDelayMs' => 1000]])->account->wallet();
            self::fail('serviva RateLimitException');
        } catch (RateLimitException $e) {
            self::assertSame(2, $e->retryAfterSeconds());
            self::assertSame('Too Many', $e->getErrorCode());
        }
        self::assertCount(4, $http->calls);
        // tre pause da 2 secondi (Retry-After), non il backoff
        self::assertSame([2000, 2000, 2000], $this->clock->sleeps);
    }

    #[Test]
    public function longRetryAfterIsCappedAndBodyRetryAfterIsRead(): void
    {
        $http = self::fake(fn () => self::json(429, [], ['Retry-After' => '3600']));
        try {
            $this->client($http, ['retry' => ['maxRetries' => 1, 'baseDelayMs' => 1, 'maxDelayMs' => 10]])->account->wallet();
            self::fail('serviva RateLimitException');
        } catch (RateLimitException $e) {
            self::assertSame(3600, $e->retryAfterSeconds());
        }
        self::assertSame([60], $this->clock->sleeps);

        $n = 0;
        $body = self::fake(function () use (&$n) {
            return ++$n === 1 ? self::json(429, ['retry_after_seconds' => 1]) : self::json(200, ['ok' => 1]);
        });
        self::assertSame(['ok' => 1], $this->client($body)->account->wallet());
    }

    #[Test]
    public function timeoutOfTheSingleCall(): void
    {
        $http = self::fake(fn (RecordedRequest $r) => throw self::networkError('Operation timed out after 20 milliseconds'));
        $this->expectException(TimeoutException::class);
        $this->client($http, ['retry' => false])->account->wallet();
    }

    #[Test]
    public function networkErrorAfterRetries(): void
    {
        $http = self::fake(fn (RecordedRequest $r) => throw self::networkError('Could not resolve host'));
        try {
            $this->client($http)->account->wallet();
            self::fail('serviva NetworkException');
        } catch (NetworkException $e) {
            self::assertSame('NETWORK_ERROR', $e->getErrorCode());
            self::assertStringNotContainsString('tok', $e->getMessage());
        }
        self::assertCount(4, $http->calls);
    }

    #[Test]
    public function cancellationBeforeTheCallAndDuringRetryPauses(): void
    {
        $http = self::fake(fn () => self::json(200, []));
        $token = new CancellationToken();
        $token->cancel();
        try {
            $this->client($http)->account->wallet(['cancellation' => $token]);
            self::fail('serviva AbortException');
        } catch (AbortException $e) {
            self::assertSame('ABORTED', $e->getErrorCode());
        }
        self::assertCount(0, $http->calls);

        $flaky = self::fake(fn () => self::json(503, []));
        $token = new CancellationToken();
        $this->clock->onSleep = fn () => $token->cancel();
        $this->expectException(AbortException::class);
        try {
            $this->client($flaky)->account->wallet(['cancellation' => $token]);
        } finally {
            self::assertCount(1, $flaky->calls);
        }
    }

    #[Test]
    public function hooksNeverSeeTheApiKeyAndCanAddHeaders(): void
    {
        $seen = [];
        $http = self::fake(fn () => self::json(200, []));
        $this->client($http, [
            'onRequest' => function (array $info) use (&$seen): array {
                $seen[] = $info;

                return ['X-Correlation-Id' => 'abc'];
            },
            'onResponse' => function (array $info) use (&$seen): void {
                $seen[] = $info;
            },
        ])->account->wallet();

        self::assertSame('GET', self::dig($seen, 0, 'method'));
        self::assertSame(0, self::dig($seen, 0, 'attempt'));
        self::assertSame('Bearer ***', self::dig($seen, 0, 'headers', 'Authorization'));
        self::assertSame(200, self::dig($seen, 1, 'status'));
        self::assertStringNotContainsString('tok', (string) json_encode($seen));
        self::assertSame('abc', $http->call(0)->header('X-Correlation-Id'));
        self::assertSame('Bearer tok', $http->call(0)->header('Authorization'));
    }

    #[Test]
    public function specialBodies(): void
    {
        $replies = [
            new Response(204),
            new Response(200, ['Content-Type' => 'text/plain'], 'ok'),
            new Response(200, ['Content-Type' => 'application/json'], '{rotto'),
            new Response(200, [], '{"a":1}'),
            new Response(200, [], ''),
        ];
        $http = self::fake(function () use (&$replies): ResponseInterface {
            return array_shift($replies) ?? throw new \LogicException('finite');
        });
        $dk = $this->client($http);
        self::assertNull($dk->http->get('/a'));
        self::assertSame('ok', $dk->http->get('/b'));
        self::assertSame('{rotto', $dk->http->get('/c'));
        self::assertSame(['a' => 1], $dk->http->get('/d'));
        self::assertNull($dk->http->get('/e'));
    }

    #[Test]
    public function rawStringBodiesGetNoJsonContentTypeAndEmptyArraysBecomeObjects(): void
    {
        $http = self::fake(fn () => self::json(200, []));
        $dk = $this->client($http);
        $dk->http->post('/raw', 'a=b', ['headers' => ['Content-Type' => 'application/x-www-form-urlencoded']]);
        $dk->http->post('/vuoto', []);
        self::assertSame('application/x-www-form-urlencoded', $http->call(0)->header('Content-Type'));
        self::assertSame('a=b', $http->call(0)->rawBody);
        self::assertSame('application/json', $http->call(1)->header('Content-Type'));
        self::assertSame('{}', $http->call(1)->rawBody);
    }

    #[Test]
    public function getNeverSendsABodyAbsoluteUrlsStayAndForeignHostsGetNoApiKey(): void
    {
        $http = self::fake(fn () => self::json(200, []));
        $dk = $this->client($http);
        $dk->http->request('GET', 'https://altro.esempio.it/x', ['a' => 1]);
        self::assertSame('https://altro.esempio.it/x', $http->call(0)->url);
        self::assertSame('', $http->call(0)->rawBody);
        self::assertNull($http->call(0)->header('Authorization'));

        $dk->http->get('https://api-dev.dokicasa.it/api/visura-catasto/1');
        self::assertSame('Bearer tok', $http->call(1)->header('Authorization'));

        $this->client($http, ['trustedHosts' => ['files.partner.it']])->http->get('https://files.partner.it/doc.pdf');
        self::assertSame('Bearer tok', $http->call(2)->header('Authorization'));
    }

    #[Test]
    public function defaultHttpClientIsGuzzleWithTheTimeoutAndAsSharesIt(): void
    {
        $dk = new DokicasaClient(['apiKey' => 'x', 'timeoutMs' => 5000]);
        self::assertInstanceOf(\GuzzleHttp\Client::class, $dk->config->httpClient);
        self::assertSame($dk->config->httpClient, $dk->as('wikicasa:1')->config->httpClient);
        self::assertSame(['X-Dokicasa-User' => 'wikicasa:1'], $dk->as('wikicasa:1')->config->headers);
        self::assertSame([], $dk->config->headers);
    }

    private static function networkError(string $message): NetworkExceptionInterface
    {
        return new class ($message) extends \RuntimeException implements NetworkExceptionInterface {
            public function getRequest(): RequestInterface
            {
                return new \Nyholm\Psr7\Request('GET', 'https://api.dokicasa.it');
            }
        };
    }
}
