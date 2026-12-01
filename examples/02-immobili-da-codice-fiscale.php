<?php

declare(strict_types=1);

// Immobili di un codice fiscale e intestatari di un'unita', con i modelli tipizzati

require __DIR__ . '/_bootstrap.php';

use Dokicasa\Scanner\Enum\CatastoType;
use Dokicasa\Scanner\Request\IntestatariCatasto;
use Dokicasa\Scanner\Request\TaxData;

$ex = Dokicasa\Examples\ExampleRunner::fromEnv();

$ex->main(function () use ($ex): void {
    $soggetto = $ex->dk->scanner->run(new TaxData(taxCode: 'RSSMRA80A01H501U'), ['onProgress' => $ex->progress(...)]);

    $count = 0;
    foreach ($ex->dk->scanner->units($soggetto) as $unit) {
        $count++;
        printf("  %s, %s %s, categoria %s, rendita %s\n", $unit->getCadastralReference(), $unit->getComune(), $unit->getIndirizzo(), $unit->getCategoria() ?? '-', $unit->getRendita() ?? '-');
    }
    printf("✓ %d immobili per il codice fiscale%s\n", $count, $count === 0 ? ' (in sandbox i codici fiscali non hanno immobili di esempio: le partite IVA si)' : '');

    $intestatari = $ex->dk->scanner->run(new IntestatariCatasto(
        comune: 'Roma',
        provincia: 'RM',
        foglio: '123',
        particella: (string) random_int(100, 9099),
        searchCatastoType: CatastoType::Fabbricati,
        subalterno: '5',
    ), ['onProgress' => $ex->progress(...)]);

    foreach ($intestatari->getOwners() as $owner) {
        printf("  %s (%s) %s %s\n", $owner->getNomeCognome(), $owner->getCodiceFiscale() ?? '-', $owner->getQuota() ?? '', $owner->getTitolarita() ?? '');
    }
    printf("✓ %d intestatari\n", count($intestatari->getOwners()));
});
