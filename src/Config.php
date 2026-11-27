<?php

declare(strict_types=1);

namespace Dokicasa;

use Dokicasa\Exception\ConfigurationException;
use Http\Discovery\Psr17FactoryDiscovery;
use Http\Discovery\Psr18ClientDiscovery;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * Configurazione risolta del client (valori di default applicati).
 *
 * @phpstan-type RetryConfig array{maxRetries: int, baseDelayMs: int, maxDelayMs: int, methods: list<string>, statuses: list<int>}
 * @phpstan-type PollingConfig array{intervalMs: int, maxIntervalMs: int, backoffFactor: float}
 * @phpstan-type ActingUserValue string|array<string, string|int>
 * @phpstan-type ClientOptions array{
 *     apiKey?: string|null,
 *     getToken?: (callable(): (string|null))|null,
 *     environment?: Environment|string|null,
 *     baseUrl?: string|null,
 *     timeoutMs?: int,
 *     retry?: false|array{maxRetries?: int, baseDelayMs?: int, maxDelayMs?: int, methods?: list<string>, statuses?: list<int>},
 *     polling?: array{intervalMs?: int, maxIntervalMs?: int, backoffFactor?: float|int},
 *     headers?: array<string, string>,
 *     actingUser?: ActingUserValue|null,
 *     actingUserHeader?: string,
 *     httpClient?: ClientInterface|null,
 *     requestFactory?: RequestFactoryInterface|null,
 *     streamFactory?: StreamFactoryInterface|null,
 *     logger?: LoggerInterface|null,
 *     onRequest?: (callable(array<string, mixed>): mixed)|null,
 *     onResponse?: (callable(array<string, mixed>): void)|null,
 *     trustedHosts?: list<string>,
 *     sleep?: (callable(int): void)|null,
 *     clock?: (callable(): float)|null,
 * }
 */
final class Config
{
    public const DEFAULT_TIMEOUT_MS = 60_000;

    /**
     * @param RetryConfig|false $retry
     * @param PollingConfig $polling
     * @param array<string, string> $headers
     * @param \Closure(): (string|null) $getToken
     * @param list<string> $trustedHosts
     * @param \Closure(int): void $sleep
     * @param \Closure(): float $clock
     * @param (\Closure(array<string, mixed>): mixed)|null $onRequest
     * @param (\Closure(array<string, mixed>): void)|null $onResponse
     */
    private function __construct(
        public readonly string $baseUrl,
        public readonly int $timeoutMs,
        public readonly array|false $retry,
        public readonly array $polling,
        public readonly array $headers,
        public readonly ClientInterface $httpClient,
        public readonly RequestFactoryInterface $requestFactory,
        public readonly StreamFactoryInterface $streamFactory,
        public readonly LoggerInterface $logger,
        public readonly \Closure $getToken,
        public readonly array $trustedHosts,
        public readonly \Closure $sleep,
        public readonly \Closure $clock,
        public readonly ?\Closure $onRequest,
        public readonly ?\Closure $onResponse,
    ) {
    }

    /**
     * @param ClientOptions $options
     */
    public static function resolve(array $options): self
    {
        $env = Environment::resolve($options['environment'] ?? null);
        $baseUrl = rtrim($options['baseUrl'] ?? $env->baseUrl(), '/');

        $apiKey = $options['apiKey'] ?? null;
        $tokenProvider = $options['getToken'] ?? null;
        if (($apiKey === null || $apiKey === '') && $tokenProvider === null) {
            $apiKey = self::envApiKey();
        }
        if (($apiKey === null || $apiKey === '') && $tokenProvider === null) {
            throw new ConfigurationException("Serve l'API key: passa 'apiKey' (o 'getToken') oppure imposta DOKICASA_API_KEY");
        }
        $getToken = $tokenProvider !== null
            ? static function () use ($tokenProvider): ?string {
                $value = $tokenProvider();

                return $value === null || $value === '' ? null : (string) $value;
            }
        : static fn (): string => (string) $apiKey;

        $timeoutMs = $options['timeoutMs'] ?? self::DEFAULT_TIMEOUT_MS;

        $retryOption = $options['retry'] ?? [];
        $retry = $retryOption === false ? false : [
            'maxRetries' => $retryOption['maxRetries'] ?? 3,
            'baseDelayMs' => $retryOption['baseDelayMs'] ?? 500,
            'maxDelayMs' => $retryOption['maxDelayMs'] ?? 10_000,
            'methods' => array_map('strtoupper', $retryOption['methods'] ?? ['GET', 'HEAD']),
            'statuses' => $retryOption['statuses'] ?? [408, 425, 429, 500, 502, 503, 504],
        ];

        $pollingOption = $options['polling'] ?? [];
        $polling = [
            'intervalMs' => $pollingOption['intervalMs'] ?? 2_000,
            'maxIntervalMs' => $pollingOption['maxIntervalMs'] ?? 15_000,
            'backoffFactor' => (float) ($pollingOption['backoffFactor'] ?? 1.5),
        ];

        $headers = $options['headers'] ?? [];
        if (isset($options['actingUser'])) {
            $headers[$options['actingUserHeader'] ?? ActingUser::DEFAULT_HEADER] = ActingUser::format($options['actingUser']);
        }

        $logger = $options['logger'] ?? new NullLogger();
        $httpClient = $options['httpClient'] ?? self::defaultHttpClient($timeoutMs, $logger);

        $trustedHosts = $options['trustedHosts'] ?? [];
        $baseHost = parse_url($baseUrl, PHP_URL_HOST);
        if (is_string($baseHost)) {
            $trustedHosts[] = $baseHost;
        }

        $sleep = $options['sleep'] ?? null;
        $clock = $options['clock'] ?? null;
        $onRequest = $options['onRequest'] ?? null;
        $onResponse = $options['onResponse'] ?? null;

        return new self(
            baseUrl: $baseUrl,
            timeoutMs: $timeoutMs,
            retry: $retry,
            polling: $polling,
            headers: $headers,
            httpClient: $httpClient,
            requestFactory: $options['requestFactory'] ?? Psr17FactoryDiscovery::findRequestFactory(),
            streamFactory: $options['streamFactory'] ?? Psr17FactoryDiscovery::findStreamFactory(),
            logger: $logger,
            getToken: \Closure::fromCallable($getToken),
            trustedHosts: array_values(array_unique(array_map('strtolower', $trustedHosts))),
            sleep: $sleep !== null ? \Closure::fromCallable($sleep) : static function (int $ms): void {
                if ($ms > 0) {
                    usleep($ms * 1000);
                }
            },
            clock: $clock !== null ? \Closure::fromCallable($clock) : static fn (): float => microtime(true) * 1000,
            onRequest: $onRequest !== null ? \Closure::fromCallable($onRequest) : null,
            onResponse: $onResponse !== null ? \Closure::fromCallable($onResponse) : null,
        );
    }

    private static function envApiKey(): ?string
    {
        $value = getenv('DOKICASA_API_KEY');
        if (is_string($value) && $value !== '') {
            return $value;
        }
        foreach ([$_ENV, $_SERVER] as $source) {
            if (isset($source['DOKICASA_API_KEY']) && is_string($source['DOKICASA_API_KEY']) && $source['DOKICASA_API_KEY'] !== '') {
                return $source['DOKICASA_API_KEY'];
            }
        }

        return null;
    }

    /**
     * Client PSR-18 di default. Con Guzzle o Symfony HttpClient installati il timeout lo
     * applica l'SDK; con altri client trovati da discovery il timeout va impostato sul client.
     */
    private static function defaultHttpClient(int $timeoutMs, LoggerInterface $logger): ClientInterface
    {
        $seconds = max(0.001, $timeoutMs / 1000);

        $guzzle = 'GuzzleHttp\\Client';
        if (class_exists($guzzle)) {
            // guzzle < 7 e' escluso da "conflict" in composer.json: la 7 e' un client PSR-18
            return new $guzzle(['timeout' => $seconds, 'connect_timeout' => min(10.0, $seconds), 'http_errors' => false]);
        }

        $symfony = 'Symfony\\Component\\HttpClient\\Psr18Client';
        $symfonyFactory = 'Symfony\\Component\\HttpClient\\HttpClient';
        if (class_exists($symfony) && class_exists($symfonyFactory) && is_callable([$symfonyFactory, 'create'])) {
            $inner = call_user_func([$symfonyFactory, 'create'], ['timeout' => $seconds, 'max_duration' => $seconds]);
            $client = new $symfony($inner);
            if ($client instanceof ClientInterface) {
                return $client;
            }
        }

        try {
            $client = Psr18ClientDiscovery::find();
        } catch (\Throwable $e) {
            throw new ConfigurationException('Nessun client HTTP PSR-18 trovato: installa guzzlehttp/guzzle o symfony/http-client, oppure passa httpClient');
        }
        $logger->debug('[dokicasa] client HTTP da discovery: timeoutMs non applicato, impostalo sul client', ['client' => $client::class]);

        return $client;
    }
}
