<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Unit;

use Dokicasa\Exception\ApiException;
use Dokicasa\Exception\AuthenticationException;
use Dokicasa\Exception\CensusInProgressException;
use Dokicasa\Exception\DokicasaException;
use Dokicasa\Exception\InsufficientFundsException;
use Dokicasa\Exception\NotFoundException;
use Dokicasa\Exception\PartnerPricingRequiredException;
use Dokicasa\Exception\PermissionException;
use Dokicasa\Exception\RateLimitException;
use Dokicasa\Exception\ScanFailedException;
use Dokicasa\Exception\ServerException;
use Dokicasa\Exception\ServiceUnavailableException;
use Dokicasa\Exception\ValidationException;
use Dokicasa\Tests\Support\TestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;

final class ErrorsTest extends TestCase
{
    /**
     * @return iterable<string, array{int, mixed, class-string<ApiException>, string}>
     */
    public static function responses(): iterable
    {
        yield 'credito insufficiente' => [400, ['error' => 'AMOUNT_NOT_ENOUGH', 'missing_amount' => 4.5], InsufficientFundsException::class, 'AMOUNT_NOT_ENOUGH'];
        yield 'censimento in corso' => [400, ['error' => 'PENDING_CENSIMENTO'], CensusInProgressException::class, 'PENDING_CENSIMENTO'];
        yield 'listino partner mancante' => [403, ['error' => 'PARTNER_PRICING_REQUIRED', 'scanner_type' => 'VISURA-CATASTO'], PartnerPricingRequiredException::class, 'PARTNER_PRICING_REQUIRED'];
        yield 'Sister fermo' => [400, ['error' => 'SISTER_FORCE_BLOCK'], ServiceUnavailableException::class, 'SISTER_FORCE_BLOCK'];
        yield 'Sister con problemi' => [400, ['error' => 'SISTER_PROBLEM'], ServiceUnavailableException::class, 'SISTER_PROBLEM'];
        yield 'ricerca fallita' => [400, ['error' => 'SEARCH_FAILED'], ServiceUnavailableException::class, 'SEARCH_FAILED'];
        yield '503' => [503, ['message' => 'giu'], ServiceUnavailableException::class, 'HTTP_503'];
        yield 'token non valido' => [401, ['message' => 'Unauthenticated.'], AuthenticationException::class, 'HTTP_401'];
        yield '403 generico' => [403, ['error' => 'ORIGIN_NOT_ALLOWED'], PermissionException::class, 'ORIGIN_NOT_ALLOWED'];
        yield '404' => [404, ['message' => 'No query results'], NotFoundException::class, 'HTTP_404'];
        yield '422' => [422, ['message' => 'dati'], ValidationException::class, 'HTTP_422'];
        yield 'codice fiscale non valido' => [500, ['error' => 'Tax Data not valid'], ValidationException::class, 'INVALID_TAX_CODE'];
        yield '429' => [429, [], RateLimitException::class, 'HTTP_429'];
        yield '502 testuale' => [502, 'Bad Gateway', ServerException::class, 'HTTP_502'];
        yield '418' => [418, null, ApiException::class, 'HTTP_418'];
    }

    /**
     * @param class-string<ApiException> $class
     */
    #[Test]
    #[DataProvider('responses')]
    public function mapsStatusAndCodeToTheRightException(int $status, mixed $body, string $class, string $code): void
    {
        $http = self::fake(fn () => is_string($body)
            ? new \Nyholm\Psr7\Response($status, ['Content-Type' => 'text/html'], $body)
            : self::json($status, $body));
        try {
            $this->client($http, ['retry' => false])->scanner->create('tax-data', ['tax_code' => 'X']);
            self::fail('serviva un errore');
        } catch (ApiException $e) {
            self::assertSame($class, $e::class);
            self::assertSame($code, $e->getErrorCode());
            self::assertSame($status, $e->status);
            self::assertSame($status, $e->getCode());
            self::assertSame('POST', $e->method);
            self::assertSame('https://api.dokicasa.it/api/scanner/tax-data', $e->url);
            self::assertInstanceOf(DokicasaException::class, $e);
        }
    }

    #[Test]
    public function insufficientFundsDetails(): void
    {
        $e = ApiException::fromResponse(400, ['error' => 'AMOUNT_NOT_ENOUGH', 'missing_amount' => 4.5, 'wallet_balance' => 1, 'total_amount' => 5.5, 'checkout_link' => 'https://pay'], 'POST', 'u');
        self::assertInstanceOf(InsufficientFundsException::class, $e);
        self::assertSame(4.5, $e->missingAmount());
        self::assertSame(1.0, $e->walletBalance());
        self::assertSame(5.5, $e->totalAmount());
        self::assertSame('https://pay', $e->checkoutLink());
    }

    #[Test]
    public function validationFieldsAndDuplicates(): void
    {
        $e = ApiException::fromResponse(422, ['data' => ['duplicate' => ['Richiesta gia in corso'], 'foglio' => 'obbligatorio']], 'POST', 'u');
        self::assertInstanceOf(ValidationException::class, $e);
        self::assertTrue($e->isDuplicate());
        self::assertSame(['obbligatorio'], $e->fields()['foglio']);

        $empty = ApiException::fromResponse(422, ['message' => 'no'], 'POST', 'u');
        self::assertInstanceOf(ValidationException::class, $empty);
        self::assertSame([], $empty->fields());
        self::assertFalse($empty->isDuplicate());

        $tax = ApiException::fromResponse(500, ['error' => 'Tax Data not valid'], 'POST', 'u');
        self::assertInstanceOf(ValidationException::class, $tax);
        self::assertSame(['tax_code' => ['Codice fiscale o partita IVA non valido']], $tax->fields());
    }

    #[Test]
    public function messages(): void
    {
        self::assertSame('<html>errore</html>', ApiException::fromResponse(500, '<html>errore</html>', 'GET', 'u')->getMessage());
        self::assertSame('Unauthenticated.', ApiException::fromResponse(401, ['message' => 'Unauthenticated.', 'error' => 'X'], 'GET', 'u')->getMessage());
        self::assertSame('ORIGIN_NOT_ALLOWED', ApiException::fromResponse(403, ['error' => 'ORIGIN_NOT_ALLOWED'], 'GET', 'u')->getMessage());
        self::assertSame('Richiesta GET https://x/api fallita con stato 418', ApiException::fromResponse(418, null, 'GET', 'https://x/api')->getMessage());
        self::assertSame(300, mb_strlen(ApiException::fromResponse(500, str_repeat('à', 400), 'GET', 'u')->getMessage()));

        $partner = ApiException::fromResponse(403, ['error' => 'PARTNER_PRICING_REQUIRED', 'scanner_type' => 'VISURA-CATASTO'], 'POST', 'u');
        self::assertInstanceOf(PartnerPricingRequiredException::class, $partner);
        self::assertSame('VISURA-CATASTO', $partner->scannerType());
    }

    #[Test]
    public function scanFailedCodes(): void
    {
        $failed = new ScanFailedException(['id' => 1, 'status' => 'ERROR', 'details' => 'TIMEOUT']);
        self::assertSame('SCAN_FAILED', $failed->getErrorCode());
        self::assertSame('Ricerca #1 terminata con stato ERROR (TIMEOUT)', $failed->getMessage());
        self::assertSame('SCAN_CANCELLED', (new ScanFailedException(['id' => 1, 'status' => 'CANCELLED']))->getErrorCode());

        $cause = new \RuntimeException('origine');
        self::assertSame($cause, (new DokicasaException('x', 'Y', $cause))->getPrevious());
    }

    #[Test]
    public function il_messaggio_del_422_dice_il_motivo(): void
    {
        $fields = ApiException::fromResponse(422, ['data' => ['foglio' => ['Il foglio non e\' valido'], 'comune' => ['Obbligatorio']]], 'POST', 'u');
        self::assertSame("foglio: Il foglio non e' valido; comune: Obbligatorio", $fields->getMessage());

        $duplicate = ApiException::fromResponse(422, ['data' => ['duplicate' => ['Hai gia\' effettuato una richiesta identica, attendi il completamento.']]], 'POST', 'u');
        self::assertSame("Hai gia' effettuato una richiesta identica, attendi il completamento.", $duplicate->getMessage());
    }
}
