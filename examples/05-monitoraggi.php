<?php

declare(strict_types=1);

// Monitoraggi: metti un immobile sotto controllo, elenca, aggiungi una nota, rimuovi

require __DIR__ . '/_bootstrap.php';

$ex = Dokicasa\Examples\ExampleRunner::fromEnv();

$ex->main(function () use ($ex): void {
    $m = $ex->dk->monitorings->fromCatasto([
        'comune' => 'Roma',
        'provincia' => 'RM',
        'foglio' => '123',
        'particella' => (string) random_int(100, 9099),
        'subalterno' => '2',
        'name' => 'Esempio SDK',
        'webhook_url' => 'https://example.com/hook',
    ]);
    $id = $ex::id($m, 'user_monitoring_id');
    printf("✓ monitoraggio #%d (immobile %s), prossimo controllo %s\n", $id, json_encode($m['immobile_id'] ?? null), json_encode($m['next_monitoring'] ?? null));

    $ex->dk->monitorings->setNote($id, 'Cliente Rossi');
    $lista = $ex->dk->monitorings->list(['type' => 'IMMOBILE', 'text' => 'Esempio']);
    printf("✓ %s monitoraggi trovati\n", json_encode($lista['total'] ?? null));

    $ex->dk->monitorings->delete($id);
    echo "✓ rimosso\n";
});
