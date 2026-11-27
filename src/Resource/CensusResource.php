<?php

declare(strict_types=1);

namespace Dokicasa\Resource;

use Dokicasa\Http\HttpClient;
use Dokicasa\ScanType;

/**
 * Censimento di zona: una richiesta padre (BULK-LIST-ADDRESSES) a cui si agganciano le
 * ricerche per indirizzo. Un solo censimento alla volta per utente (CensusInProgressException).
 *
 * @phpstan-import-type RequestOptions from HttpClient
 * @phpstan-import-type CreateScanOptions from ScannerResource
 * @phpstan-import-type WaitOptions from ScannerResource
 * @phpstan-import-type RunOptions from ScannerResource
 */
final class CensusResource
{
    public function __construct(
        private readonly HttpClient $http,
        private readonly ScannerResource $scanner,
    ) {
    }

    /**
     * Apre il censimento. searchMode 'MULTI_ADDRESS' = ricerca singola su piu' vie (max 5).
     *
     * @param 'PROPERTY_OWNERS'|'MULTI_ADDRESS'|null $searchMode
     * @param CreateScanOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function create(?string $searchMode = null, array $options = []): array
    {
        return $this->scanner->create(ScanType::BulkListAddresses, $searchMode !== null ? ['search_mode' => $searchMode] : [], $options);
    }

    /**
     * Primo passo per indirizzo: restituisce gli indirizzi catastali candidati (result.addresses).
     *
     * @param array{indirizzo: string, comune: string, provincia: string} $params
     * @param RunOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function findAddresses(array $params, array $options = []): array
    {
        return $this->scanner->run(ScanType::ListAddresses, $params + ['search_catasto_type' => 'F'], $options);
    }

    /**
     * Aggiunge al censimento un indirizzo scelto tra quelli di findAddresses().
     *
     * @param array{indirizzo: string, comune: string, provincia: string, address_value: string, numero_civico: string, civico_a?: string} $params
     * @param CreateScanOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function addAddress(int $parentId, array $params, array $options = []): array
    {
        return $this->scanner->create(
            ScanType::ListAddresses,
            ['search_catasto_type' => 'F', 'scanner_request_parent_id' => $parentId] + $params,
            $options,
        );
    }

    /**
     * Passa alla ricerca degli intestatari sugli immobili trovati.
     *
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function switchToOwners(int $parentId, array $options = []): array
    {
        return $this->scanner->update($parentId, ['search_mode' => 'PROPERTY_OWNERS'], $options);
    }

    /**
     * Aspetta la fine del censimento (tutte le ricerche figlie).
     *
     * @param WaitOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function wait(int $parentId, array $options = []): array
    {
        return $this->scanner->wait($parentId, $options);
    }

    /**
     * @param array{text?: string|null, page?: int|null} $query
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function list(array $query = [], array $options = []): array
    {
        $text = $query['text'] ?? null;
        $options['query'] = [
            'page' => $query['page'] ?? null,
            'filter' => $text !== null && $text !== '' ? ['text' => $text] : null,
        ];

        return $this->http->json('GET', '/api/bulk-list-addresses', null, $options);
    }

    /**
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function get(int $id, array $options = []): array
    {
        return $this->http->json('GET', "/api/bulk-list-addresses/{$id}", null, $options);
    }
}
