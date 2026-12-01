<?php

declare(strict_types=1);

namespace Dokicasa;

/**
 * Stato della ricerca dei proprietari accanto a ogni unita' (`owners_lookup`), presente solo
 * nelle ricerche lanciate con `with_owners` (list-addresses con address_value, catasto).
 *
 * ```php
 * $owners = OwnersLookup::from($dk->scanner->get($id));   // anche da results() o da un webhook
 * if ($owners?->isDone()) { echo "{$owners->done} unita' con i proprietari"; }
 * ```
 */
final class OwnersLookup
{
    /** Unita' cercate al massimo se non si passa owners_max_units. */
    public const DEFAULT_MAX_UNITS = 100;

    /** Valore massimo accettato per owners_max_units. */
    public const MAX_UNITS_LIMIT = 200;

    public const PENDING = 'PENDING';
    public const RUNNING = 'RUNNING';
    public const DONE = 'DONE';
    public const TOO_MANY_UNITS = 'TOO_MANY_UNITS';
    public const INSUFFICIENT_FUNDS = 'INSUFFICIENT_FUNDS';
    public const NO_UNITS = 'NO_UNITS';
    public const ERROR = 'ERROR';

    /**
     * @param array<array-key, mixed> $raw il JSON originale, con eventuali campi futuri
     */
    public function __construct(
        public readonly string $status,
        public readonly ?int $unitsTotal = null,
        public readonly ?int $done = null,
        public readonly ?int $reused = null,
        public readonly ?int $failed = null,
        public readonly ?int $running = null,
        public readonly ?int $maxUnits = null,
        public readonly ?string $error = null,
        public readonly ?string $completedAt = null,
        public readonly array $raw = [],
    ) {
    }

    /**
     * Dal JSON di `owners_lookup` (es. `{"status":"DONE","units_total":19,...}`).
     *
     * @param array<array-key, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        $int = static fn (string $key): ?int => isset($data[$key]) && is_numeric($data[$key]) ? (int) $data[$key] : null;
        $str = static fn (string $key): ?string => isset($data[$key]) && is_scalar($data[$key]) && $data[$key] !== '' ? (string) $data[$key] : null;

        return new self(
            $str('status') ?? self::PENDING,
            $int('units_total'),
            $int('done'),
            $int('reused'),
            $int('failed'),
            $int('running'),
            $int('max_units'),
            $str('error'),
            $str('completed_at'),
            $data,
        );
    }

    /**
     * Legge `owners_lookup` da una richiesta (get/run/wait), da una pagina di results(), da un
     * webhook (`scanner_request.owners_lookup`) o dal blocco stesso. null se la ricerca non
     * aveva `with_owners`.
     *
     * @param array<array-key, mixed> $data
     */
    public static function from(array $data): ?self
    {
        if (is_array($data['owners_lookup'] ?? null)) {
            return self::fromArray($data['owners_lookup']);
        }
        $request = $data['scanner_request'] ?? null;
        if (is_array($request) && is_array($request['owners_lookup'] ?? null)) {
            return self::fromArray($request['owners_lookup']);
        }
        // il blocco owners_lookup passato da solo: ha lo stato e i contatori, non l'id della richiesta
        if (isset($data['status']) && !isset($data['id']) && OwnersLookupStatus::tryFrom(is_string($data['status']) ? $data['status'] : '') !== null) {
            return self::fromArray($data);
        }

        return null;
    }

    public function statusEnum(): ?OwnersLookupStatus
    {
        return OwnersLookupStatus::tryFrom($this->status);
    }

    /** true se la ricerca dei proprietari e' finita (con o senza successo). */
    public function isFinal(): bool
    {
        return OwnersLookupStatus::isFinalStatus($this->status);
    }

    /** true se i proprietari sono stati cercati (DONE): si leggono dai risultati. */
    public function isDone(): bool
    {
        return $this->status === self::DONE;
    }

    /**
     * true se la ricerca dei proprietari non e' partita (TOO_MANY_UNITS, INSUFFICIENT_FUNDS):
     * in questi casi non si paga nulla per i proprietari e `error` spiega il motivo.
     */
    public function isRejected(): bool
    {
        return $this->status === self::TOO_MANY_UNITS || $this->status === self::INSUFFICIENT_FUNDS;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function toArray(): array
    {
        return $this->raw;
    }
}
