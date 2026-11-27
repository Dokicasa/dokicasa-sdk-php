<?php

declare(strict_types=1);

// Ogni caso di errore con la sua classe: cosa mostrare all'utente

use Dokicasa\DokicasaClient;
use Dokicasa\Exception\AuthenticationException;
use Dokicasa\Exception\CensusInProgressException;
use Dokicasa\Exception\InsufficientFundsException;
use Dokicasa\Exception\PartnerPricingRequiredException;
use Dokicasa\Exception\RateLimitException;
use Dokicasa\Exception\ScanFailedException;
use Dokicasa\Exception\ServiceUnavailableException;
use Dokicasa\Exception\TimeoutException;
use Dokicasa\Exception\ValidationException;

require __DIR__ . '/_bootstrap.php';

$ex = Dokicasa\Examples\ExampleRunner::fromEnv();

function spiega(\Throwable $e): string
{
    return match (true) {
        $e instanceof InsufficientFundsException => sprintf('Credito insufficiente: mancano %s €. Ricarica: %s', $e->missingAmount(), $e->checkoutLink()),
        $e instanceof ValidationException && $e->isDuplicate() => 'Hai appena fatto la stessa ricerca: attendi il risultato',
        $e instanceof ValidationException => 'Dati da correggere: ' . implode(', ', array_map(
            static fn (string $campo, array $messaggi): string => "{$campo} ({$messaggi[0]})",
            array_keys($e->fields()),
            $e->fields(),
        )),
        $e instanceof CensusInProgressException => "C'e' gia' un censimento in corso",
        $e instanceof ServiceUnavailableException => "Il catasto e' momentaneamente non disponibile, riprova piu' tardi",
        $e instanceof RateLimitException => sprintf('Troppe richieste: riprova tra %d secondi', $e->retryAfterSeconds() ?? 60),
        $e instanceof PartnerPricingRequiredException => sprintf('Ricerca %s non abilitata sul tuo account', $e->scannerType()),
        $e instanceof AuthenticationException => 'API key non valida o scaduta',
        $e instanceof ScanFailedException => sprintf('Ricerca non riuscita (%s)', json_encode($e->request['details'] ?? $e->request['status'] ?? null)),
        $e instanceof TimeoutException => "La ricerca sta impiegando piu' del previsto: il risultato arrivera' comunque",
        default => 'Errore inatteso: ' . $e->getMessage(),
    };
}

$ex->main(function () use ($ex): void {
    // 1. dati mancanti -> ValidationException con i campi
    try {
        $ex->dk->scanner->create('visura-catasto', ['comune' => 'Roma']);
    } catch (\Throwable $e) {
        echo '1. ', spiega($e), "\n";
    }

    // 2. stessa ricerca due volte -> doppione
    $p = $ex->parcel(['subalterno' => '1']);
    $ex->dk->scanner->create('intestatari-catasto', $p);
    try {
        $ex->dk->scanner->create('intestatari-catasto', $p);
    } catch (\Throwable $e) {
        echo '2. ', spiega($e), "\n";
    }

    // 3. API key sbagliata -> AuthenticationException
    $sbagliato = new DokicasaClient(['apiKey' => 'chiave-sbagliata', 'environment' => getenv('DOKICASA_ENV') ?: 'sandbox']);
    try {
        $sbagliato->account->wallet();
    } catch (\Throwable $e) {
        echo '3. ', spiega($e), "\n";
    }

    // 4. attesa troppo corta -> TimeoutException (la ricerca continua lato server)
    $id = $ex::id($ex->dk->scanner->create('tax-data', ['tax_code' => 'RSSMRA80A01H501U']));
    try {
        $ex->dk->scanner->wait($id, ['timeoutMs' => 500]);
    } catch (\Throwable $e) {
        echo '4. ', spiega($e), "\n";
    }
});
