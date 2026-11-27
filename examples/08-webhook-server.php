<?php

declare(strict_types=1);

// Riceve i webhook delle ricerche e ne verifica la firma (HMAC-SHA256 con la tua API key).
// Avvio: DOKICASA_API_KEY=... php -S localhost:8787 examples/08-webhook-server.php
// poi passa 'webhook' => 'https://<tuo-host>/dokicasa' nella creazione della ricerca.
// La versione Laravel e' in 08-webhook-laravel.php.

use Dokicasa\Exception\WebhookSignatureException;
use Dokicasa\Webhook;

require __DIR__ . '/../vendor/autoload.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || ($_SERVER['REQUEST_URI'] ?? '') !== '/dokicasa') {
    http_response_code(404);

    return;
}

$secret = (string) getenv('DOKICASA_API_KEY');
$signature = $_SERVER['HTTP_SIGNATURE'] ?? null;

try {
    // corpo GREZZO, prima di decodificare il JSON: la firma e' calcolata su questi byte
    $evento = Webhook::parse((string) file_get_contents('php://input'), is_string($signature) ? $signature : null, $secret);
} catch (WebhookSignatureException $e) {
    error_log('✗ webhook rifiutato: ' . $e->getMessage());
    http_response_code(401);

    return;
}

// 'webhook' manda { scanner_request: {...} }, 'callback' la richiesta compatta
$richiesta = is_array($evento['scanner_request'] ?? null) ? $evento['scanner_request'] : $evento;
error_log(sprintf('✓ webhook: ricerca #%s %s', json_encode($richiesta['id'] ?? null), json_encode($richiesta['status'] ?? null)));

// rispondi 2xx anche ai doppioni (stesso id): l'invio viene ritentato sugli errori di rete
http_response_code(200);
echo 'ok';
