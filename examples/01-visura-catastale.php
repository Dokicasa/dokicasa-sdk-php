<?php

declare(strict_types=1);

// Visura catastale: lancio, avanzamento, download del PDF su file (a blocchi)

require __DIR__ . '/_bootstrap.php';

$ex = Dokicasa\Examples\ExampleRunner::fromEnv();

$ex->main(function () use ($ex): void {
    $visura = $ex->dk->scanner->run(
        'visura-catasto',
        $ex->parcel(['subalterno' => '3', 'tipo_visura' => 'ANALITICA']),
        ['onProgress' => $ex->progress(...)],
    );
    printf("✓ visura #%s %s\n", json_encode($visura['id'] ?? null), json_encode($visura['status'] ?? null));

    // una cartella esistente: il nome del file arriva dal server
    $file = $ex->dk->scanner->downloadDocument($visura, sys_get_temp_dir());
    printf("✓ salvata %s (%d byte)\n", $file->path, $file->bytes);
});
