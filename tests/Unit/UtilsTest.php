<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Unit;

use Dokicasa\ActingUser;
use Dokicasa\Environment;
use Dokicasa\ScannerRequestStatus;
use Dokicasa\Support\Utils;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class UtilsTest extends TestCase
{
    #[Test]
    public function buildQuery(): void
    {
        self::assertSame('', Utils::buildQuery(null));
        self::assertSame('', Utils::buildQuery(['a' => null]));
        self::assertSame('?on=1&off=0&f[x][]=1&f[x][]=2&f[y]=z', rawurldecode(Utils::buildQuery(['on' => true, 'off' => false, 'f' => ['x' => [1, 2], 'y' => 'z']])));
        self::assertSame('?s=SUCCESS', Utils::buildQuery(['s' => ScannerRequestStatus::Success]));
        self::assertSame('?e=sandbox', Utils::buildQuery(['e' => Environment::Sandbox]));
    }

    #[Test]
    public function parseRetryAfter(): void
    {
        self::assertSame(7, Utils::parseRetryAfter('7'));
        self::assertSame(2, Utils::parseRetryAfter('1.5'));
        self::assertNull(Utils::parseRetryAfter(null));
        self::assertNull(Utils::parseRetryAfter('boh'));
        $now = (int) (strtotime('2026-11-19T10:00:00Z') * 1000);
        self::assertSame(30, Utils::parseRetryAfter('Thu, 19 Nov 2026 10:00:30 GMT', $now));
        self::assertSame(0, Utils::parseRetryAfter('Thu, 19 Nov 2026 09:00:00 GMT', $now));
    }

    #[Test]
    public function backoffDelayGrowsAndStaysBelowTheMax(): void
    {
        self::assertSame(50, Utils::backoffDelay(0, 100, 1000, fn () => 0.0));
        self::assertSame(800, Utils::backoffDelay(3, 100, 1000, fn () => 1.0));
        self::assertSame(1000, Utils::backoffDelay(10, 100, 1000, fn () => 1.0));
        $random = Utils::backoffDelay(2, 100, 1000);
        self::assertGreaterThanOrEqual(200, $random);
        self::assertLessThanOrEqual(400, $random);
    }

    #[Test]
    public function filenameFromContentDisposition(): void
    {
        self::assertSame('visura.pdf', Utils::filenameFromContentDisposition('attachment; filename="visura.pdf"'));
        self::assertSame('mappa.pdf', Utils::filenameFromContentDisposition('inline; filename=mappa.pdf'));
        self::assertSame('fallback.pdf', Utils::filenameFromContentDisposition("attachment; filename*=UTF-8''%E0%A4%A.pdf; filename=\"fallback.pdf\""));
        self::assertSame('città.pdf', Utils::filenameFromContentDisposition("attachment; filename*=UTF-8''citt%C3%A0.pdf"));
        self::assertSame('passwd', Utils::filenameFromContentDisposition('attachment; filename="../../etc/passwd"'));
        self::assertNull(Utils::filenameFromContentDisposition(null));
        self::assertNull(Utils::filenameFromContentDisposition('attachment'));
    }

    #[Test]
    public function actingUserFormats(): void
    {
        self::assertSame('wikicasa:1', ActingUser::format('wikicasa:1'));
        self::assertSame('wikicasa:98765', ActingUser::format(['source' => 'wikicasa', 'id' => 98765]));
        self::assertSame('email:mario@agenzia.it', ActingUser::format(['email' => 'mario@agenzia.it']));
        $this->expectException(\InvalidArgumentException::class);
        ActingUser::format(['nome' => 'x']);
    }

    #[Test]
    public function finalStatusesAndEnvironments(): void
    {
        self::assertTrue(ScannerRequestStatus::isFinalStatus('SUCCESS'));
        self::assertTrue(ScannerRequestStatus::Cancelled->isFinal());
        self::assertFalse(ScannerRequestStatus::isFinalStatus('SCANNING'));
        self::assertFalse(ScannerRequestStatus::isFinalStatus(null));
        self::assertSame('https://api.dokicasa.it', Environment::resolve(null)->baseUrl());
        self::assertSame('https://api-dev.dokicasa.it', Environment::resolve('sandbox')->baseUrl());
    }
}
