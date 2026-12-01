<?php

declare(strict_types=1);

// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\Scanner\Enum\SearchMode;
use Dokicasa\ScanType;

/**
 * Censimento di zona (piu' vie, o proprietari degli immobili).
 *
 * POST /api/scanner/bulk-list-addresses
 *
 * ```php
 * $result = $dk->scanner->run(new BulkListAddresses());
 * ```
 */
final class BulkListAddresses extends AbstractScanRequest
{
    protected ?SearchMode $searchMode = null;

    /**
     * @param SearchMode|string|null $searchMode Modalita' del censimento (senza: censimento di zona semplice)
     *
     * @throws InvalidRequestException
     */
    public function __construct(
        SearchMode|string|null $searchMode = null,
    ) {
        $this->searchMode = $this->toEnum(SearchMode::class, 'search_mode', $searchMode);
        $this->validate();
    }

    public static function scanType(): ScanType
    {
        return ScanType::BulkListAddresses;
    }

    protected static function definition(): array
    {
        return [
            'search_mode' => ['prop' => 'searchMode', 'type' => 'enum', 'required' => false, 'enum' => SearchMode::class],
        ];
    }

    /** Modalita' del censimento (senza: censimento di zona semplice) */
    public function getSearchMode(): ?SearchMode
    {
        return $this->searchMode;
    }

    /**
     * Modalita' del censimento (senza: censimento di zona semplice)
     *
     * @throws InvalidRequestException
     */
    public function withSearchMode(SearchMode|string|null $searchMode): static
    {
        $copy = clone $this;
        $copy->searchMode = $copy->toEnum(SearchMode::class, 'search_mode', $searchMode);
        $copy->validate();

        return $copy;
    }
}
