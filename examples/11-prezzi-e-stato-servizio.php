<?php

declare(strict_types=1);

// Prima di lanciare: prezzo e crediti per tipo, stato di Sister, saldo

use Dokicasa\Exception\DokicasaException;

require __DIR__ . '/_bootstrap.php';

$ex = Dokicasa\Examples\ExampleRunner::fromEnv();

$ex->main(function () use ($ex): void {
    $catalogo = $ex->dk->system->services();
    $stato = $ex->dk->system->health();
    $heartbeat = $ex->dk->system->heartbeat();
    $wallet = $ex->dk->account->wallet();

    foreach (['VISURA-CATASTO', 'ISPEZIONE-TAX-DATA', 'MAPPA-CATASTO', 'BULK-LIST-ADDRESSES'] as $tipo) {
        $s = $catalogo[$tipo] ?? null;
        if (is_array($s)) {
            $prezzo = is_array($s['product'] ?? null) ? ($s['product']['amount'] ?? '-') : '-';
            printf("%-22s %6s €  crediti: %s\n", $tipo, is_scalar($prezzo) ? (string) $prezzo : '-', !empty($s['has_credits']) ? 'si' : 'no');
        }
    }
    printf(
        "Sister: %s (accetta richieste: %s), problemi noti: %s\n",
        json_encode($stato['status'] ?? null),
        json_encode($stato['accepting_requests'] ?? null),
        json_encode($heartbeat['has_sister_problems'] ?? null),
    );
    printf("Saldo: %s €\n", json_encode($wallet['wallet'] ?? null));

    // l'SDK puo' fare il controllo da solo: se Sister e' fermo non lancia e non spende
    try {
        $r = $ex->dk->scanner->create(
            'visura-catasto',
            ['comune' => 'Roma', 'provincia' => 'RM', 'foglio' => '1', 'particella' => '2', 'tipo_visura' => 'SINTETICA'],
            ['checkHealth' => true],
        );
        echo 'lanciata ', json_encode($r['scanner_request_id'] ?? null), "\n";
    } catch (DokicasaException $e) {
        echo 'non lanciata: ', $e->getErrorCode(), ' ', $e->getMessage(), "\n";
    }
});
