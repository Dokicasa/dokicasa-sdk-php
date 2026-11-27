<?php

declare(strict_types=1);

namespace Dokicasa\Tests\E2e;

use Dokicasa\DokicasaClient;
use Dokicasa\Exception\ValidationException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Prove contro la sandbox vera (api-dev.dokicasa.it): dati di esempio, nessun costo.
 * Mai la produzione: l'ambiente e' fissato a sandbox.
 *
 *   DOKICASA_E2E_API_KEY=... vendor/bin/phpunit --testsuite e2e
 */
final class StagingTest extends TestCase
{
    private DokicasaClient $dk;

    protected function setUp(): void
    {
        $key = getenv('DOKICASA_E2E_API_KEY');
        if (!is_string($key) || $key === '') {
            self::markTestSkipped('DOKICASA_E2E_API_KEY non impostata: prove sulla sandbox saltate');
        }
        $this->dk = new DokicasaClient([
            'apiKey' => $key,
            'environment' => 'sandbox',
            'baseUrl' => null,
            'polling' => ['intervalMs' => 1500, 'maxIntervalMs' => 8000],
        ]);
        self::assertSame('https://api-dev.dokicasa.it', $this->dk->config->baseUrl);
    }

    #[Test]
    public function systemAndAccount(): void
    {
        $health = $this->dk->system->health();
        self::assertIsBool($health['accepting_requests'] ?? null);
        self::assertGreaterThan(5, count($this->dk->system->services()));
        self::assertIsBool($this->dk->system->heartbeat()['has_sister_problems'] ?? null);
        self::assertArrayHasKey('wallet', $this->dk->account->wallet());
    }

    #[Test]
    public function catastoSearchUntilTheEnd(): void
    {
        $progress = [];
        $res = $this->dk->scanner->run('catasto', [
            'comune' => 'Roma',
            'provincia' => 'RM',
            'foglio' => '123',
            'particella' => (string) random_int(100, 9099),
            'search_catasto_type' => 'F',
        ], [
            'timeoutMs' => 240_000,
            'onProgress' => function (array $p) use (&$progress): void {
                $progress[] = $p['status'];
            },
        ]);
        self::assertSame('SUCCESS', $res['status']);
        self::assertNotEmpty($progress);
    }

    #[Test]
    public function validationErrorsAreTyped(): void
    {
        try {
            $this->dk->scanner->create('visura-catasto', ['comune' => 'Roma']);
            self::fail('serviva ValidationException');
        } catch (ValidationException $e) {
            self::assertNotEmpty($e->fields());
        }
    }
}
