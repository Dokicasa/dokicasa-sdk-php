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
 *
 * Ricerche con `with_owners`: arrivano due webhook allo stesso URL, con la stessa firma.
 * Il primo (`event` = scanner_completed) a ricerca finita, con `next_webhook` che annuncia il
 * secondo; il secondo (`event` = owners_lookup_completed) quando i proprietari sono pronti.
 * Senza `with_owners` il corpo resta `{"scanner_request": {...}}`, senza `event`.
 *
 * ```php
 * $event = Webhook::parse($raw, $signature, $apiKey);
 * if (Webhook::isOwnersLookupCompleted($event)) { ... leggi i risultati ... }
 * elseif (Webhook::expectsOwnersWebhook($event)) { ... ricerca pronta, proprietari in arrivo ... }
 * ```
 */
final class Webhook
{
    public const SIGNATURE_HEADER = 'Signature';

    /** Ricerca conclusa (primo webhook; anche il formato senza `event`). */
    public const EVENT_SCANNER_COMPLETED = 'scanner_completed';

    /** Proprietari pronti (secondo webhook, solo con `with_owners`). */
    public const EVENT_OWNERS_LOOKUP_COMPLETED = 'owners_lookup_completed';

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

    /**
     * Tipo di evento di un webhook gia' decodificato: il campo `event`, oppure
     * scanner_completed per il formato senza `event` (`{"scanner_request": {...}}`).
     * null se il corpo non e' un webhook di ricerca.
     *
     * @param array<array-key, mixed> $payload
     */
    public static function eventType(array $payload): ?string
    {
        if (is_string($payload['event'] ?? null) && $payload['event'] !== '') {
            return $payload['event'];
        }

        return is_array($payload['scanner_request'] ?? null) ? self::EVENT_SCANNER_COMPLETED : null;
    }

    /**
     * La richiesta scanner contenuta nel webhook (`scanner_request`), o null.
     *
     * @param array<array-key, mixed> $payload
     *
     * @return array<array-key, mixed>|null
     */
    public static function scannerRequest(array $payload): ?array
    {
        return is_array($payload['scanner_request'] ?? null) ? $payload['scanner_request'] : null;
    }

    /**
     * Stato dei proprietari (`scanner_request.owners_lookup`), o null se la ricerca non aveva
     * `with_owners`.
     *
     * @param array<array-key, mixed> $payload
     */
    public static function ownersLookup(array $payload): ?OwnersLookup
    {
        $request = self::scannerRequest($payload);

        return $request !== null ? OwnersLookup::from($request) : null;
    }

    /**
     * true se e' il secondo webhook: i proprietari di ogni unita' sono pronti (o la loro
     * ricerca si e' chiusa: vedi ownersLookup()->status).
     *
     * @param array<array-key, mixed> $payload
     */
    public static function isOwnersLookupCompleted(array $payload): bool
    {
        return self::eventType($payload) === self::EVENT_OWNERS_LOOKUP_COMPLETED;
    }

    /**
     * true se e' il primo webhook di una ricerca con `with_owners` e ne arrivera' un secondo
     * (owners_lookup_completed) con i proprietari.
     *
     * @param array<array-key, mixed> $payload
     */
    public static function expectsOwnersWebhook(array $payload): bool
    {
        if (self::eventType($payload) !== self::EVENT_SCANNER_COMPLETED) {
            return false;
        }
        $next = $payload['next_webhook'] ?? null;
        if (is_array($next) && ($next['event'] ?? null) === self::EVENT_OWNERS_LOOKUP_COMPLETED) {
            return true;
        }
        $owners = self::ownersLookup($payload);

        return $owners !== null && !$owners->isFinal();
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
