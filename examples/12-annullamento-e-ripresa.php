<?php

declare(strict_types=1);

// Annullare un'attesa (es. l'utente chiude la pagina, il job ha poco tempo) e riprenderla dopo:
// la ricerca va avanti lato server

use Dokicasa\CancellationToken;
use Dokicasa\Exception\AbortException;

require __DIR__ . '/_bootstrap.php';

$ex = Dokicasa\Examples\ExampleRunner::fromEnv();

$ex->main(function () use ($ex): void {
    $id = $ex::id($ex->dk->scanner->create('elenco-immobili', $ex->parcel()));

    // annulla dopo mezzo secondo (in un'app vera: un flag in cache, un segnale, connection_aborted()...)
    $start = microtime(true);
    $token = new CancellationToken(static fn (): bool => microtime(true) - $start > 0.5);
    try {
        $ex->dk->scanner->wait($id, ['cancellation' => $token, 'onProgress' => $ex->progress(...)]);
    } catch (AbortException) {
        echo "Attesa annullata, la ricerca continua...\n";
    }

    // in alternativa: 'onProgress' => fn ($p) => $continua   (false = smetti di aspettare)
    $fine = $ex->dk->scanner->wait($id, ['onProgress' => $ex->progress(...), 'timeoutMs' => 5 * 60_000]);
    printf("✓ ripresa e conclusa: #%d %s\n", $id, json_encode($fine['status'] ?? null));
});
