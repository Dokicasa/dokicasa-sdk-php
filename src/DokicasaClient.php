<?php

declare(strict_types=1);

namespace Dokicasa;

use Dokicasa\Http\HttpClient;
use Dokicasa\Resource\AccountResource;
use Dokicasa\Resource\CensusResource;
use Dokicasa\Resource\MonitoringsResource;
use Dokicasa\Resource\ScannerResource;
use Dokicasa\Resource\SystemResource;

/**
 * Client DokiCasa.
 *
 * ```php
 * $dk = new DokicasaClient(['apiKey' => getenv('DOKICASA_API_KEY'), 'environment' => 'sandbox']);
 * $visura = $dk->scanner->run('visura-catasto', [...], ['onProgress' => fn ($p) => print($p['percentage'])]);
 * $dk->scanner->downloadDocument($visura, __DIR__ . '/visura.pdf');
 * ```
 *
 * @phpstan-import-type ClientOptions from Config
 * @phpstan-import-type ActingUserValue from Config
 */
final class DokicasaClient
{
    public const VERSION = '0.4.0';

    public readonly Config $config;

    public readonly HttpClient $http;

    public readonly ScannerResource $scanner;

    public readonly CensusResource $census;

    public readonly MonitoringsResource $monitorings;

    public readonly AccountResource $account;

    public readonly SystemResource $system;

    /**
     * @param ClientOptions $options
     */
    public function __construct(private readonly array $options = [])
    {
        $this->config = Config::resolve($options);
        $this->http = new HttpClient($this->config);
        $this->scanner = new ScannerResource($this->http, $this->config);
        $this->census = new CensusResource($this->http, $this->scanner);
        $this->monitorings = new MonitoringsResource($this->http);
        $this->account = new AccountResource($this->http);
        $this->system = new SystemResource($this->http);
    }

    /**
     * @param ClientOptions $options
     */
    public static function create(array $options = []): self
    {
        return new self($options);
    }

    /**
     * Copia del client che chiama per conto di un utente (partner SSO, header X-Dokicasa-User).
     * Stesse opzioni e stesso client HTTP; il client originale non cambia.
     *
     * ```php
     * $agente = $dk->as(['source' => 'wikicasa', 'id' => 98765]);
     * $agente->account->wallet();
     * ```
     *
     * @param ActingUserValue $user
     */
    public function as(string|array $user): self
    {
        return new self(['actingUser' => $user, 'httpClient' => $this->config->httpClient] + $this->options);
    }
}
