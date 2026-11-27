<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Unit;

use Dokicasa\Exception\WebhookSignatureException;
use Dokicasa\Webhook;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class WebhookTest extends TestCase
{
    private const SECRET = 'api-token-del-partner';

    private const BODY = '{"scanner_request":{"id":42,"status":"SUCCESS"}}';

    private static function signature(string $body = self::BODY): string
    {
        return hash_hmac('sha256', $body, self::SECRET);
    }

    #[Test]
    public function validSignature(): void
    {
        self::assertTrue(Webhook::verify(self::BODY, self::signature(), self::SECRET));
        self::assertTrue(Webhook::verify(self::BODY, ' ' . strtoupper(self::signature()) . ' ', self::SECRET));
        self::assertTrue(Webhook::verify((new Psr17Factory())->createStream(self::BODY), self::signature(), self::SECRET));
    }

    #[Test]
    public function invalidMissingOrTamperedSignature(): void
    {
        self::assertFalse(Webhook::verify(self::BODY, 'abc', self::SECRET));
        self::assertFalse(Webhook::verify(self::BODY, null, self::SECRET));
        self::assertFalse(Webhook::verify(self::BODY, '', self::SECRET));
        self::assertFalse(Webhook::verify(self::BODY . ' ', self::signature(), self::SECRET));
        self::assertFalse(Webhook::verify(self::BODY, self::signature(), ''));
        self::assertFalse(Webhook::verify(self::BODY, self::signature(), 'altro-token'));
    }

    #[Test]
    public function parseReturnsTheJsonOnlyWithAValidSignature(): void
    {
        self::assertSame(['scanner_request' => ['id' => 42, 'status' => 'SUCCESS']], Webhook::parse(self::BODY, self::signature(), self::SECRET));

        $this->expectException(WebhookSignatureException::class);
        $this->expectExceptionMessage('Firma del webhook non valida');
        Webhook::parse(self::BODY, 'x', self::SECRET);
    }

    #[Test]
    public function psr7RequestReadsBodyAndHeaderAndLeavesTheStreamReadable(): void
    {
        $request = new ServerRequest('POST', '/dokicasa', ['Signature' => self::signature()], self::BODY);
        self::assertTrue(Webhook::verify($request, null, self::SECRET));
        self::assertSame(['scanner_request' => ['id' => 42, 'status' => 'SUCCESS']], Webhook::parse($request, null, self::SECRET));
        self::assertSame(self::BODY, (string) $request->getBody());

        $unsigned = new ServerRequest('POST', '/dokicasa', [], self::BODY);
        self::assertFalse(Webhook::verify($unsigned, null, self::SECRET));
        self::assertTrue(Webhook::verify($unsigned, self::signature(), self::SECRET));
    }

    #[Test]
    public function signedButNotJson(): void
    {
        try {
            Webhook::parse('ok', self::signature('ok'), self::SECRET);
            self::fail('serviva WebhookSignatureException');
        } catch (WebhookSignatureException $e) {
            self::assertSame('INVALID_PAYLOAD', $e->getErrorCode());
        }
    }
}
