<?php

declare(strict_types=1);

namespace Dokicasa\Examples;

use Dokicasa\DokicasaClient;
use Dokicasa\Exception\ApiException;
use Dokicasa\Exception\DokicasaException;
use Psr\Log\AbstractLogger;

/**
 * Client condiviso dagli esempi: DOKICASA_API_KEY obbligatoria, DOKICASA_ENV = sandbox (default) | production.
 * Avvio: DOKICASA_API_KEY=... php examples/01-visura-catastale.php
 */
final class ExampleRunner
{
    public readonly DokicasaClient $dk;

    public static function fromEnv(): self
    {
        if ((getenv('DOKICASA_API_KEY') ?: '') === '') {
            fwrite(STDERR, "Imposta DOKICASA_API_KEY (la chiave di test e' su docs.dokicasa.it/market-scanner#test)\n");
            exit(1);
        }

        return new self(getenv('DOKICASA_ENV') ?: 'sandbox');
    }

    public function __construct(string $env)
    {
        $logger = getenv('DEBUG') ? new class () extends AbstractLogger {
            public function log($level, string|\Stringable $message, array $context = []): void
            {
                fwrite(STDERR, sprintf("[%s] %s %s\n", is_string($level) ? $level : 'log', $message, json_encode($context)));
            }
        } : null;

        // l'API key arriva da DOKICASA_API_KEY: non serve passarla
        $this->dk = new DokicasaClient(['environment' => $env, 'logger' => $logger]);
    }

    /**
     * Stampa l'avanzamento di una ricerca.
     *
     * @param array{id: int, status: string, percentage: int|float, source: string} $p
     */
    public function progress(array $p): void
    {
        printf("  ↻ %-9s %3d%%\n", $p['status'], (int) $p['percentage']);
    }

    /**
     * Particella casuale: l'API blocca come doppione la stessa ricerca di documenti per un'ora.
     *
     * @param array<string, mixed> $extra
     *
     * @return array<string, mixed>
     */
    public function parcel(array $extra = []): array
    {
        return $extra + [
            'comune' => 'Roma',
            'provincia' => 'RM',
            'foglio' => '123',
            'particella' => (string) random_int(100, 9099),
            'search_catasto_type' => 'F',
        ];
    }

    /**
     * Id numerico da una risposta (scanner_request_id, id, user_monitoring_id...).
     *
     * @param array<array-key, mixed> $data
     */
    public static function id(array $data, string $key = 'scanner_request_id'): int
    {
        $value = $data[$key] ?? null;

        return is_int($value) || (is_string($value) && ctype_digit($value)) ? (int) $value : 0;
    }

    /**
     * Esegue l'esempio e stampa gli errori in modo leggibile.
     *
     * @param callable(): void $fn
     */
    public function main(callable $fn): void
    {
        try {
            $fn();
        } catch (DokicasaException $e) {
            $status = $e instanceof ApiException ? " HTTP {$e->status}" : '';
            fwrite(STDERR, sprintf("✗ %s [%s]%s %s\n", (new \ReflectionClass($e))->getShortName(), $e->getErrorCode(), $status, $e->getMessage()));
            exit(1);
        }
    }
}
