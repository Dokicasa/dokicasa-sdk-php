<?php

declare(strict_types=1);

namespace Dokicasa\Resource;

use Dokicasa\Http\HttpClient;

/**
 * Monitoraggi di immobili e soggetti (avvisi di variazione).
 *
 * @phpstan-import-type RequestOptions from HttpClient
 */
final class MonitoringsResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * @param array{page?: int, type?: 'IMMOBILE'|'SOGGETTO', source?: string, status?: string, text?: string, change_owner?: bool, sort_ends_at?: 'asc'|'desc'} $query
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function list(array $query = [], array $options = []): array
    {
        $page = $query['page'] ?? null;
        $sort = $query['sort_ends_at'] ?? null;
        unset($query['page'], $query['sort_ends_at']);
        $options['query'] = ['page' => $page, 'sort_ends_at' => $sort, 'filter' => $query];

        return $this->http->json('GET', '/api/users/me/monitorings', null, $options);
    }

    /**
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function ids(array $options = []): array
    {
        return $this->http->json('GET', '/api/users/me/monitorings-ids', null, $options);
    }

    /**
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function get(int $id, array $options = []): array
    {
        return $this->http->json('GET', "/api/user-monitorings/{$id}", null, $options);
    }

    /**
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function delete(int $id, array $options = []): array
    {
        return $this->http->json('DELETE', "/api/user-monitorings/{$id}", null, $options);
    }

    /**
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function renew(int $id, array $options = []): array
    {
        return $this->http->json('POST', "/api/user-monitorings/{$id}/renew", [], ['retry' => false] + $options);
    }

    /**
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function setNote(int $id, string $note, array $options = []): array
    {
        return $this->http->json('PATCH', "/api/user-monitorings/{$id}/note", ['note' => $note], $options);
    }

    /**
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function setWebhook(int $id, ?string $webhookUrl, array $options = []): array
    {
        return $this->http->json('PATCH', "/api/user-monitorings/{$id}/webhook", ['webhook_url' => $webhookUrl], $options);
    }

    /**
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function reactivateAll(array $options = []): array
    {
        return $this->http->json('POST', '/api/users/me/user-monitorings/reactivate-all', [], ['retry' => false] + $options);
    }

    /**
     * Mette in monitoraggio un immobile a partire dai dati catastali (a pagamento).
     *
     * @param array{foglio: string, particella: string, subalterno?: string, comune: string, provincia: string, search_catasto_type?: 'F'|'T', sezione_comune?: string, name?: string, note?: string, webhook_url?: string} $params
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed> {immobile_id, user_monitoring_id, created, scanned, last_monitoring?, next_monitoring?}
     */
    public function fromCatasto(array $params, array $options = []): array
    {
        return $this->http->json('POST', '/api/monitoring/from-catasto', $params, ['retry' => false] + $options);
    }
}
