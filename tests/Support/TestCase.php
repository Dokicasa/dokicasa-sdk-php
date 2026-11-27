<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Support;

use Dokicasa\DokicasaClient;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use Psr\Http\Message\ResponseInterface;

/**
 * @phpstan-import-type ClientOptions from \Dokicasa\Config
 */
abstract class TestCase extends \PHPUnit\Framework\TestCase
{
    protected FakeClock $clock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->clock = new FakeClock();
    }

    /**
     * @param array<string, string> $headers
     */
    protected static function json(int $status, mixed $body, array $headers = []): ResponseInterface
    {
        return new Response(
            $status,
            ['Content-Type' => 'application/json'] + $headers,
            $body === null ? null : json_encode($body, JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @param callable(RecordedRequest): ResponseInterface $handler
     */
    protected static function fake(callable $handler): FakeHttpClient
    {
        return new FakeHttpClient($handler);
    }

    /**
     * Client di prova: client HTTP finto, tempo finto, ritentativi veloci.
     *
     * @param ClientOptions $extra
     */
    protected function client(FakeHttpClient $http, array $extra = []): DokicasaClient
    {
        $factory = new Psr17Factory();

        return new DokicasaClient($extra + [
            'apiKey' => 'tok',
            'httpClient' => $http,
            'requestFactory' => $factory,
            'streamFactory' => $factory,
            'retry' => ['maxRetries' => 3, 'baseDelayMs' => 1, 'maxDelayMs' => 5],
            'sleep' => $this->clock->sleep(...),
            'clock' => $this->clock->now(...),
        ]);
    }

    /**
     * Legge un valore annidato da un array decodificato: get($r, 'result', 'pdf_path').
     */
    protected static function dig(mixed $data, string|int ...$keys): mixed
    {
        foreach ($keys as $key) {
            if (!is_array($data) || !array_key_exists($key, $data)) {
                return null;
            }
            $data = $data[$key];
        }

        return $data;
    }
}
