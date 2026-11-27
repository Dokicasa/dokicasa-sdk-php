<?php

declare(strict_types=1);

// Risultati filtrati, filtri disponibili, documenti collegati, export Excel e monitoraggio di tutto

require __DIR__ . '/_bootstrap.php';

$ex = Dokicasa\Examples\ExampleRunner::fromEnv();

$ex->main(function () use ($ex): void {
    $ricerca = $ex->dk->scanner->run('catasto', $ex->parcel(), ['onProgress' => $ex->progress(...)]);
    $id = $ex::id($ricerca, 'id');

    $filters = $ex->dk->scanner->filters($id)['filters'] ?? [];
    echo 'Filtri disponibili: ', json_encode(is_array($filters) ? array_keys($filters) : []), "\n";

    $pagina = $ex->dk->scanner->results($id, ['per_page' => 20, 'filters' => ['categoria' => ['A/2', 'A/3']]]);
    printf("✓ %s immobili (A/2 e A/3), pagina %s/%s\n", json_encode($pagina['total'] ?? null), json_encode($pagina['current_page'] ?? null), json_encode($pagina['last_page'] ?? null));

    echo 'Documenti: ', count($ex->dk->scanner->documents($id)), "\n";
    if (getenv('CON_COSTI')) {
        echo json_encode($ex->dk->scanner->exportXls($id, ['categoria' => ['A/2']])), "\n";  // a pagamento, arriva per email
        echo json_encode($ex->dk->scanner->monitor($id, ['models' => []])), "\n";           // a pagamento: monitora tutto
    }
});
