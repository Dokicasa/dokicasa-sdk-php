<?php

declare(strict_types=1);

namespace Dokicasa\Http;

use Dokicasa\CancellationToken;
use Dokicasa\Config;
use Dokicasa\DokicasaClient;
use Dokicasa\DownloadedFile;
use Dokicasa\Exception\AbortException;
use Dokicasa\Exception\ApiException;
use Dokicasa\Exception\DokicasaException;
use Dokicasa\Exception\NetworkException;
use Dokicasa\Exception\RateLimitException;
use Dokicasa\Exception\TimeoutException;
use Dokicasa\StreamCopier;
use Dokicasa\Support\Utils;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

/**
 * Client HTTP: autenticazione, ritentativi, Retry-After, annullamento ed errori tipizzati.
 *
 * Opzioni di ogni chiamata ($options):
 * - query: array — parametri in query string (stile Laravel);
 * - headers: array<string, string> — header aggiunti;
 * - retry: bool — forza (true) o vieta (false) i ritentativi;
 * - cancellation: CancellationToken — annulla prima di ogni tentativo e durante le pause.
 *
 * @phpstan-type RequestOptions array{
 *     query?: array<array-key, mixed>|null,
 *     headers?: array<string, string>,
 *     retry?: bool|null,
 *     cancellation?: CancellationToken|null,
 * }
 */
final class HttpClient
{
    public function __construct(private readonly Config $config)
    {
    }

    public function baseUrl(): string
    {
        return $this->config->baseUrl;
    }

    /**
     * @param RequestOptions $options
     */
    public function request(string $method, string $path, mixed $body = null, array $options = []): mixed
    {
        $response = $this->send(strtoupper($method), $path, $body, $options);

        return $this->parseBody($response);
    }

    /**
     * @param RequestOptions $options
     */
    public function get(string $path, array $options = []): mixed
    {
        return $this->request('GET', $path, null, $options);
    }

    /**
     * @param RequestOptions $options
     */
    public function post(string $path, mixed $body = null, array $options = []): mixed
    {
        return $this->request('POST', $path, $body, $options);
    }

    /**
     * @param RequestOptions $options
     */
    public function patch(string $path, mixed $body = null, array $options = []): mixed
    {
        return $this->request('PATCH', $path, $body, $options);
    }

    /**
     * @param RequestOptions $options
     */
    public function put(string $path, mixed $body = null, array $options = []): mixed
    {
        return $this->request('PUT', $path, $body, $options);
    }

    /**
     * @param RequestOptions $options
     */
    public function delete(string $path, array $options = []): mixed
    {
        return $this->request('DELETE', $path, null, $options);
    }

    /**
     * Risposta JSON come array (null o corpo vuoto -> [], scalare -> ['value' => ...]).
     *
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function json(string $method, string $path, mixed $body = null, array $options = []): array
    {
        $data = $this->request($method, $path, $body, $options);
        if (is_array($data)) {
            return $data;
        }

        return $data === null ? [] : ['value' => $data];
    }

    /**
     * Scarica un file (PDF, XLSX...) a blocchi, con il nome da Content-Disposition.
     *
     * @param string|resource|null $to percorso del file, cartella esistente (nome dal server),
     *                                 resource scrivibile, oppure null per avere lo stream
     * @param RequestOptions $options
     */
    public function download(string $pathOrUrl, mixed $to = null, array $options = []): DownloadedFile
    {
        $options['headers'] = ['Accept' => '*/*'] + ($options['headers'] ?? []);
        $response = $this->send('GET', $pathOrUrl, null, $options);
        $contentType = $response->getHeaderLine('Content-Type') ?: null;
        $filename = Utils::filenameFromContentDisposition($response->getHeaderLine('Content-Disposition') ?: null);

        if ($to === null) {
            return new DownloadedFile($contentType, $filename, $response->getBody(), null, $response->getBody()->getSize());
        }
        $copied = StreamCopier::copy($response->getBody(), $to, $filename, $options['cancellation'] ?? null);

        return new DownloadedFile($contentType, $filename, null, $copied['path'], $copied['bytes']);
    }

    /**
     * URL assoluto: i path relativi si appoggiano al baseUrl, gli URL completi restano tali.
     *
     * @param array<array-key, mixed>|null $query
     */
    public function url(string $pathOrUrl, ?array $query = null): string
    {
        $base = preg_match('#^https?://#i', $pathOrUrl) === 1
            ? $pathOrUrl
            : $this->config->baseUrl . '/' . ltrim($pathOrUrl, '/');
        $qs = Utils::buildQuery($query);
        if ($qs !== '' && str_contains($base, '?')) {
            $qs = '&' . substr($qs, 1);
        }

        return $base . $qs;
    }

    /**
     * @param RequestOptions $options
     */
    private function send(string $method, string $path, mixed $body, array $options): ResponseInterface
    {
        $url = $this->url($path, $options['query'] ?? null);
        $retry = $this->config->retry;
        $forced = $options['retry'] ?? null;
        $retryAllowed = $forced === false ? false : ($forced === true || ($retry !== false && in_array($method, $retry['methods'], true)));
        $maxRetries = $retry !== false && $retryAllowed ? $retry['maxRetries'] : 0;
        $cancellation = $options['cancellation'] ?? null;

        for ($attempt = 0; ; $attempt++) {
            try {
                return $this->attempt($method, $url, $body, $options, $attempt);
            } catch (DokicasaException $error) {
                $delay = $this->retryDelay($error, $attempt, $maxRetries);
                if ($delay === null) {
                    throw $error;
                }
                $this->config->logger->warning('[dokicasa] ritento la chiamata', [
                    'method' => $method,
                    'url' => $url,
                    'attempt' => $attempt + 1,
                    'delayMs' => $delay,
                    'error' => $error->getMessage(),
                ]);
                $this->sleep($delay, $cancellation);
            }
        }
    }

    /**
     * @param RequestOptions $options
     */
    private function attempt(string $method, string $url, mixed $body, array $options, int $attempt): ResponseInterface
    {
        $cancellation = $options['cancellation'] ?? null;
        $cancellation?->throwIfCancelled();
        $token = ($this->config->getToken)();

        $headers = array_merge(
            ['Accept' => 'application/json', 'User-Agent' => 'dokicasa-php/' . DokicasaClient::VERSION],
            $this->config->headers,
            $options['headers'] ?? [],
        );
        if ($token !== null && $this->mayReceiveToken($url)) {
            $headers['Authorization'] = 'Bearer ' . $token;
        }

        $stream = null;
        if ($body !== null && $method !== 'GET' && $method !== 'HEAD') {
            if ($body instanceof StreamInterface) {
                $stream = $body;
            } elseif (is_string($body)) {
                $stream = $this->config->streamFactory->createStream($body);
            } else {
                if (!self::hasHeader($headers, 'Content-Type')) {
                    $headers['Content-Type'] = 'application/json';
                }
                $stream = $this->config->streamFactory->createStream($this->encodeJson($body));
            }
        }

        // gli hook non vedono mai la API key; onRequest puo' restituire header da aggiungere
        $info = ['method' => $method, 'url' => $url, 'attempt' => $attempt, 'headers' => self::redact($headers)];
        if ($this->config->onRequest !== null) {
            $extra = ($this->config->onRequest)($info);
            if (is_array($extra)) {
                foreach ($extra as $name => $value) {
                    if (is_string($name) && is_scalar($value)) {
                        $headers[$name] = (string) $value;
                    }
                }
            }
        }

        $request = $this->config->requestFactory->createRequest($method, $url);
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }
        if ($stream !== null) {
            $request = $request->withBody($stream);
        }

        $started = ($this->config->clock)();
        try {
            $response = $this->config->httpClient->sendRequest($request);
        } catch (ClientExceptionInterface $e) {
            $wrapped = self::isTimeout($e)
                ? new TimeoutException(sprintf('Nessuna risposta da %s %s entro %d ms', $method, $url, $this->config->timeoutMs), $e)
                : new NetworkException(sprintf('Chiamata %s %s non riuscita: %s', $method, $url, $e->getMessage()), $e);
            $this->notifyResponse($info + ['status' => 0, 'durationMs' => ($this->config->clock)() - $started, 'error' => $wrapped]);
            throw $wrapped;
        }

        $status = $response->getStatusCode();
        $this->notifyResponse($info + ['status' => $status, 'durationMs' => ($this->config->clock)() - $started]);
        if ($status >= 200 && $status < 300) {
            return $response;
        }

        $parsed = null;
        try {
            $parsed = $this->parseBody($response);
        } catch (\Throwable) {
            // corpo illeggibile: si va avanti senza
        }
        $retryAfter = Utils::parseRetryAfter($response->getHeaderLine('Retry-After') ?: null);
        if ($retryAfter === null && is_array($parsed) && isset($parsed['retry_after_seconds']) && is_numeric($parsed['retry_after_seconds'])) {
            $retryAfter = (int) ceil(max(0, (float) $parsed['retry_after_seconds']));
        }

        throw ApiException::fromResponse($status, $parsed, $method, $url, $retryAfter);
    }

    /**
     * Attesa prima del prossimo tentativo, o null se non si ritenta.
     */
    private function retryDelay(DokicasaException $error, int $attempt, int $maxRetries): ?int
    {
        $retry = $this->config->retry;
        if ($retry === false || $attempt >= $maxRetries || $error instanceof AbortException) {
            return null;
        }
        $temporary = $error instanceof NetworkException
            || $error instanceof TimeoutException
            || ($error instanceof ApiException && in_array($error->status, $retry['statuses'], true));
        if (!$temporary) {
            return null;
        }
        if ($error instanceof RateLimitException && $error->retryAfterSeconds() !== null) {
            return min($error->retryAfterSeconds() * 1000, $retry['maxDelayMs'] * 6);
        }

        return Utils::backoffDelay($attempt, $retry['baseDelayMs'], $retry['maxDelayMs']);
    }

    /**
     * Pausa annullabile: dorme a fette e controlla il token.
     */
    public function sleep(int $ms, ?CancellationToken $cancellation = null): void
    {
        $cancellation?->throwIfCancelled();
        if ($cancellation === null) {
            ($this->config->sleep)($ms);

            return;
        }
        $end = ($this->config->clock)() + $ms;
        while (($left = (int) ceil($end - ($this->config->clock)())) > 0) {
            ($this->config->sleep)(min($left, 200));
            $cancellation->throwIfCancelled();
        }
    }

    public function now(): float
    {
        return ($this->config->clock)();
    }

    private function parseBody(ResponseInterface $response): mixed
    {
        if ($response->getStatusCode() === 204) {
            return null;
        }
        $text = (string) $response->getBody();
        if ($text === '') {
            return null;
        }
        $type = $response->getHeaderLine('Content-Type');
        if (str_contains($type, 'json') || preg_match('/^\s*[{\[]/', $text) === 1) {
            try {
                return json_decode($text, true, 512, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
            } catch (\JsonException) {
                return $text;
            }
        }

        return $text;
    }

    /**
     * La API key va solo agli host fidati: quello del baseUrl, quelli in trustedHosts e
     * *.dokicasa.it in https. Un URL assoluto altrove (es. un link esterno) la riceverebbe.
     */
    private function mayReceiveToken(string $url): bool
    {
        $host = parse_url($url, PHP_URL_HOST);
        if (!is_string($host)) {
            return true;
        }
        $host = strtolower($host);
        if (in_array($host, $this->config->trustedHosts, true)) {
            return true;
        }

        return str_starts_with(strtolower($url), 'https://') && ($host === 'dokicasa.it' || str_ends_with($host, '.dokicasa.it'));
    }

    private function encodeJson(mixed $body): string
    {
        // [] e oggetti vuoti come {} (l'API si aspetta un oggetto)
        if ($body === []) {
            return '{}';
        }

        return json_encode($body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
    }

    /**
     * @param array<string, mixed> $info
     */
    private function notifyResponse(array $info): void
    {
        if ($this->config->onResponse !== null) {
            ($this->config->onResponse)($info);
        }
    }

    /**
     * @param array<string, string> $headers
     */
    private static function hasHeader(array $headers, string $name): bool
    {
        foreach (array_keys($headers) as $key) {
            if (strcasecmp($key, $name) === 0) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<string, string> $headers
     *
     * @return array<string, string>
     */
    private static function redact(array $headers): array
    {
        foreach ($headers as $name => $value) {
            if (strcasecmp($name, 'Authorization') === 0) {
                $headers[$name] = 'Bearer ***';
            }
        }

        return $headers;
    }

    private static function isTimeout(ClientExceptionInterface $e): bool
    {
        $message = strtolower($e->getMessage());

        return str_contains($message, 'timed out')
            || str_contains($message, 'timeout')
            || str_contains($message, 'curl error 28')
            || str_contains($message, 'max duration');
    }
}
