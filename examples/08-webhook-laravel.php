<?php

declare(strict_types=1);

// Webhook in Laravel: copia la classe in app/Http/Controllers e la rotta in routes/api.php
// (le rotte api non hanno il CSRF). La API key sta in config/services.php:
//     'dokicasa' => ['api_key' => env('DOKICASA_API_KEY')],
//
//     Route::post('/dokicasa/webhook', DokicasaWebhookController::class);

namespace App\Http\Controllers;

use Dokicasa\Exception\WebhookSignatureException;
use Dokicasa\Webhook;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class DokicasaWebhookController
{
    public function __invoke(Request $request): Response
    {
        try {
            // getContent() e' il corpo grezzo: mai $request->all() o json_encode per la firma
            $evento = Webhook::parse($request->getContent(), $request->header('Signature'), (string) config('services.dokicasa.api_key'));
        } catch (WebhookSignatureException) {
            return response('firma non valida', 401);
        }

        $richiesta = $evento['scanner_request'] ?? $evento;
        // es. dispatch(new ElaboraRisultatoDokicasa($richiesta)); idempotente sull'id

        return response('ok', 200);
    }
}
