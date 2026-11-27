<?php

declare(strict_types=1);

// Ricerche in piu' passi: quando l'API chiede di scegliere (piu' immobili, sezioni, omonimi)

require __DIR__ . '/_bootstrap.php';

$ex = Dokicasa\Examples\ExampleRunner::fromEnv();

$ex->main(function () use ($ex): void {
    $dati = $ex->parcel(['tipo_visura' => 'ANALITICA', 'enable_multi_step' => true]);
    $visura = $ex->dk->scanner->run('visura-catasto', $dati, ['onProgress' => $ex->progress(...)]);
    $result = is_array($visura['result'] ?? null) ? $visura['result'] : [];

    if (!empty($result['needs_selection'])) {
        $opzioni = is_array($result['rows_immobili'] ?? null) ? $result['rows_immobili'] : [];
        echo 'Da scegliere: ', json_encode(array_column($opzioni, 'label')), "\n";
        $scelta = is_array($opzioni[0] ?? null) ? ($opzioni[0]['value'] ?? null) : null;
        $visura = $ex->dk->scanner->run('visura-catasto', ['selected_value' => $scelta] + $dati, ['onProgress' => $ex->progress(...)]);
        $result = is_array($visura['result'] ?? null) ? $visura['result'] : [];
    }
    printf("✓ visura #%s: %s\n", json_encode($visura['id'] ?? null), json_encode($result['pdf_path'] ?? null));
});
