<?php

declare(strict_types=1);

namespace Dokicasa;

use Dokicasa\Exception\WebhookSignatureException;
use Psr\Http\Message\MessageInterface;
use Psr\Http\Message\StreamInterface;

/**
 * Verifica dei webhook e delle callback di DokiCasa: l'header `Signature` e' l'HMAC-SHA256
 * (esadecimale) del corpo grezzo della richiesta, con chiave la API key del destinatario.
 * Va calcolato sul corpo cosi' come arriva, prima di decodificare il JSON.
 *
 * ```php
 * // PHP puro
 * $event = Webhook::parse(file_get_contents('php://input'), $_SERVER['HTTP_SIGNATURE'] ?? null, $apiKey);
 * // PSR-7 (Slim, Mezzio, Symfony con psr-http-message-bridge...)
 * $event = Webhook::parse($request, null, $apiKey);
 * ```
 */
final class Webhook
{
    public const SIGNATURE_HEADER = 'Signature';

    /**
     * true se la firma corrisponde al corpo. Mai eccezioni: corpo, firma o segreto mancanti = false.
     *
     * @param string|StreamInterface|MessageInterface $body corpo grezzo, o la richiesta PSR-7 intera
     * @param string|null $signature valore dell'header Signature (con una richiesta PSR-7 si legge da li' se null)
     */
    public static function verify(string|StreamInterface|MessageInterface $body, ?string $signature, string $secret): bool
    {
        if ($body instanceof MessageInterface) {
            $signature ??= $body->getHeaderLine(self::SIGNATURE_HEADER);
        }
        if ($signature === null || trim($signature) === '' || $secret === '') {
            return false;
        }
        $expected = hash_hmac('sha256', self::rawBody($body), $secret);

        return hash_equals($expected, strtolower(trim($signature)));
    }

    /**
     * Come verify() ma restituisce il JSON gia' decodificato, o lancia WebhookSignatureException.
     *
     * @param string|StreamInterface|MessageInterface $body corpo grezzo, o la richiesta PSR-7 intera
     *
     * @return array<array-key, mixed>
     *
     * @throws WebhookSignatureException
     */
    public static function parse(string|StreamInterface|MessageInterface $body, ?string $signatureHeader, string $secret): array
    {
        if (!self::verify($body, $signatureHeader, $secret)) {
            throw new WebhookSignatureException();
        }
        try {
            $data = json_decode(self::rawBody($body), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new WebhookSignatureException('Corpo del webhook non JSON', 'INVALID_PAYLOAD');
        }
        if (!is_array($data)) {
            throw new WebhookSignatureException('Corpo del webhook non JSON', 'INVALID_PAYLOAD');
        }

        return $data;
    }

    private static function rawBody(string|StreamInterface|MessageInterface $body): string
    {
        if ($body instanceof MessageInterface) {
            $body = $body->getBody();
        }
        if ($body instanceof StreamInterface) {
            if ($body->isSeekable()) {
                $body->rewind();
            }
            $text = $body->getContents();
            if ($body->isSeekable()) {
                $body->rewind();
            }

            return $text;
        }

        return $body;
    }
}
