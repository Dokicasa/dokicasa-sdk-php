<?php

declare(strict_types=1);

// Visura catastale: richiesta tipizzata, avanzamento, download del PDF su file (a blocchi)

require __DIR__ . '/_bootstrap.php';

use Dokicasa\Scanner\Enum\TipoVisura;
use Dokicasa\Scanner\Request\VisuraCatasto;

$ex = Dokicasa\Examples\ExampleRunner::fromEnv();

$ex->main(function () use ($ex): void {
    $richiesta = new VisuraCatasto(
        comune: 'Roma',
        provincia: 'RM',
        foglio: '123',
        particella: (string) random_int(100, 9099),
        tipoVisura: TipoVisura::Analitica,
        subalterno: '3',
    );

    $visura = $ex->dk->scanner->run($richiesta, ['onProgress' => $ex->progress(...)]);
    printf("✓ visura #%d %s in %d secondi\n", $visura->getId(), $visura->getStatus()?->value, $visura->getFinishedAt()?->getTimestamp() - $visura->getCreatedAt()?->getTimestamp());

    if ($visura->isNegative()) {
        echo "nessun documento per questo immobile\n";

        return;
    }

    // una cartella esistente: il nome del file arriva dal server
    $file = $ex->dk->scanner->downloadDocument($visura, sys_get_temp_dir());
    printf("✓ salvata %s (%d byte)\n", $file->path, $file->bytes);
});
