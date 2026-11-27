<?php

declare(strict_types=1);

// Immobili di un soggetto da codice fiscale (o partita IVA) e intestatari di un immobile

require __DIR__ . '/_bootstrap.php';

$ex = Dokicasa\Examples\ExampleRunner::fromEnv();

$ex->main(function () use ($ex): void {
    $soggetto = $ex->dk->scanner->run('tax-data', ['tax_code' => 'RSSMRA80A01H501U'], ['onProgress' => $ex->progress(...)]);
    $result = is_array($soggetto['result'] ?? null) ? $soggetto['result'] : [];
    $immobili = is_array($result['immobili'] ?? null) ? $result['immobili'] : [];
    printf("✓ %d immobili per il codice fiscale\n", count($immobili));

    $intestatari = $ex->dk->scanner->run('intestatari-catasto', $ex->parcel(['subalterno' => '5']), ['onProgress' => $ex->progress(...)]);
    echo '✓ intestatari: ', substr((string) json_encode($intestatari['result'] ?? null), 0, 200), "\n";
});
