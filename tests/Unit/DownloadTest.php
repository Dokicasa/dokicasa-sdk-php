<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Unit;

use Dokicasa\Tests\Support\FakeHttpClient;
use Dokicasa\Tests\Support\TestCase;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\Attributes\Test;

final class DownloadTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = sys_get_temp_dir() . '/dokicasa-php-test-' . bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        foreach (glob($this->dir . '/*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->dir);
        parent::tearDown();
    }

    private static function pdfServer(string $disposition = "attachment; filename*=UTF-8''visura%20Rossi.pdf"): FakeHttpClient
    {
        return self::fake(fn () => new Response(200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => $disposition], '%PDF-1.4 ' . str_repeat('x', 200_000)));
    }

    #[Test]
    public function streamsToAFileWithTheApiKeyAndTheServerFilename(): void
    {
        $http = self::pdfServer();
        $request = ['id' => 55, 'status' => 'SUCCESS', 'result' => ['pdf_path' => 'https://api.dokicasa.it/api/visura-catasto/55']];
        $file = $this->client($http)->scanner->downloadDocument($request, $this->dir . '/out.pdf');

        self::assertSame('visura Rossi.pdf', $file->filename);
        self::assertSame('application/pdf', $file->contentType);
        self::assertSame($this->dir . '/out.pdf', $file->path);
        self::assertSame(200_009, $file->bytes);
        self::assertStringStartsWith('%PDF', (string) file_get_contents($this->dir . '/out.pdf'));
        self::assertSame('Bearer tok', $http->call(0)->header('Authorization'));
        self::assertSame('*/*', $http->call(0)->header('Accept'));
    }

    #[Test]
    public function intoADirectoryUsesTheServerFilenameWithoutPaths(): void
    {
        $file = $this->client(self::pdfServer('attachment; filename="../../etc/mappa.pdf"'))->scanner->downloadDocument('/api/mappa-catasto/1', $this->dir);
        self::assertSame($this->dir . DIRECTORY_SEPARATOR . 'mappa.pdf', $file->path);
        self::assertFileExists($this->dir . '/mappa.pdf');
    }

    #[Test]
    public function toAResourceOrAsAStream(): void
    {
        $handle = fopen('php://memory', 'w+b');
        self::assertIsResource($handle);
        $file = $this->client(self::pdfServer())->scanner->downloadDocument('/api/visura-catasto/1', $handle);
        rewind($handle);
        self::assertSame(200_009, strlen((string) stream_get_contents($handle)));
        self::assertNull($file->path);
        fclose($handle);

        $streamed = $this->client(self::pdfServer())->scanner->downloadDocument('/api/visura-catasto/1');
        self::assertNotNull($streamed->body);
        self::assertStringStartsWith('%PDF', $streamed->contents());
        self::assertSame(200_009, $streamed->saveTo($this->dir . '/copia.pdf'));
        self::assertFileExists($this->dir . '/copia.pdf');
    }
}
