<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Unit;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Le classi generate (src/Scanner/{Enum,Request,Model}, docs/ricerche.md) devono
 * corrispondere alla specifica in spec/scanner.json: chi aggiorna la specifica senza
 * rigenerare se ne accorge qui.
 */
final class GeneratedCodeTest extends TestCase
{
    #[Test]
    public function il_codice_generato_e_allineato_alla_specifica(): void
    {
        $root = dirname(__DIR__, 2);
        exec(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg("{$root}/tools/generate.php") . ' --check 2>&1', $output, $code);

        self::assertSame(0, $code, implode("\n", $output));
    }
}
