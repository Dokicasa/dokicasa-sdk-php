<?php

declare(strict_types=1);

// Censimento di zona: padre, indirizzi candidati, aggiunta, attesa, risultati pagina per pagina

use Dokicasa\Exception\CensusInProgressException;

require __DIR__ . '/_bootstrap.php';

$ex = Dokicasa\Examples\ExampleRunner::fromEnv();

$ex->main(function () use ($ex): void {
    try {
        $padre = $ex::id($ex->dk->census->create('MULTI_ADDRESS'));
    } catch (CensusInProgressException) {
        echo "C'e' gia' un censimento in corso: riprova quando finisce\n";

        return;
    }

    $via = ['indirizzo' => 'Via Roma', 'comune' => 'Torino', 'provincia' => 'TO'];
    $candidati = $ex->dk->census->findAddresses($via);
    $result = is_array($candidati['result'] ?? null) ? $candidati['result'] : [];
    $indirizzi = is_array($result['addresses'] ?? null) ? $result['addresses'] : [];
    $valore = (string) array_key_first($indirizzi);
    echo 'Indirizzo scelto: ', json_encode($indirizzi[$valore] ?? null), "\n";

    $ex->dk->census->addAddress($padre, $via + ['address_value' => $valore, 'numero_civico' => '10']);
    $censimento = $ex->dk->census->wait($padre, ['onProgress' => $ex->progress(...), 'timeoutMs' => 10 * 60_000]);
    printf("✓ censimento #%d %s\n", $padre, json_encode($censimento['status'] ?? null));

    $n = 0;
    foreach ($ex->dk->scanner->iterateResults($padre) as $immobile) {
        if (++$n <= 3) {
            echo ' - ', substr((string) json_encode($immobile), 0, 120), "\n";
        }
    }
    printf("✓ %d immobili trovati\n", $n);
});
