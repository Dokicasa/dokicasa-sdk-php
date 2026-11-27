<?php

declare(strict_types=1);

// Partner SSO: chiamate per conto dei propri utenti (header X-Dokicasa-User)

use Dokicasa\Exception\ApiException;

require __DIR__ . '/_bootstrap.php';

$ex = Dokicasa\Examples\ExampleRunner::fromEnv();

$ex->main(function () use ($ex): void {
    $agente = $ex->dk->as(['source' => 'wikicasa', 'id' => 98765]);   // oppure ->as(['email' => 'mario@agenzia.it'])
    try {
        echo "wallet dell'agente: ", json_encode($agente->account->wallet()), "\n";
    } catch (ApiException $e) {
        echo "wallet dell'agente: errore {$e->status} {$e->getErrorCode()}\n";
    }
    // il client originale resta del partner
    echo 'wallet del partner: ', json_encode($ex->dk->account->wallet()), "\n";
});
