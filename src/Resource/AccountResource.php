<?php

declare(strict_types=1);

namespace Dokicasa\Resource;

use Dokicasa\Http\HttpClient;

/**
 * Conto dell'utente: wallet, movimenti, crediti.
 *
 * @phpstan-import-type RequestOptions from HttpClient
 */
final class AccountResource
{
    public function __construct(private readonly HttpClient $http)
    {
    }

    /**
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed> {wallet, real_wallet}
     */
    public function wallet(array $options = []): array
    {
        return $this->http->json('GET', '/api/users/me/wallet', null, $options);
    }

    /**
     * @param array{page?: int, per_page?: int} $query
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function walletTransactions(array $query = [], array $options = []): array
    {
        $options['query'] = $query;

        return $this->http->json('GET', '/api/users/me/wallet-transactions', null, $options);
    }

    /**
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function credits(array $options = []): array
    {
        return $this->http->json('GET', '/api/users/me/credits', null, $options);
    }

    /**
     * Crediti, wallet e abbonamenti in una chiamata.
     *
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function overview(array $options = []): array
    {
        return $this->http->json('GET', '/api/users/me/overview', null, $options);
    }
}
