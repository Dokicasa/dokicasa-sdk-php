<?php

declare(strict_types=1);

namespace Dokicasa\Resource;

use Dokicasa\Http\HttpClient;

/**
 * Stato del servizio e catalogo prezzi.
 *
 * @phpstan-import-type RequestOptions from HttpClient
 */
final class SystemResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * Stato di Sister e della coda, anche per tipo di ricerca.
     *
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function health(array $options = []): array
    {
        return $this->http->json('GET', '/api/scanner/health', null, $options);
    }

    /**
     * Problemi noti su Sister (banner).
     *
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed> {has_sister_problems, sister_maintenance?}
     */
    public function heartbeat(array $options = []): array
    {
        return $this->http->json('GET', '/api/sister-heartbeat', null, $options);
    }

    /**
     * Catalogo servizi: prezzo, crediti disponibili, link di acquisto per ogni tipo.
     *
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function services(array $options = []): array
    {
        return $this->http->json('GET', '/api/list-services', null, $options);
    }

    /**
     * true se il Market Scanner e' disattivato dall'amministrazione.
     *
     * @param RequestOptions $options
     */
    public function isMarketScannerDisabled(array $options = []): bool
    {
        $res = $this->http->json('GET', '/api/market-scanner-status', null, $options);

        return !empty($res['market_scanner_disabled']);
    }
}
