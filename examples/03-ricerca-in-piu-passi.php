<?php

declare(strict_types=1);

// Ricerche in piu' passi: prima le scelte, poi si rilancia la stessa richiesta con il valore scelto

require __DIR__ . '/_bootstrap.php';

use Dokicasa\Exception\ScanFailedException;
use Dokicasa\Scanner\Request\ImmobiliByName;
use Dokicasa\Scanner\Request\ListAddresses;

$ex = Dokicasa\Examples\ExampleRunner::fromEnv();

$ex->main(function () use ($ex): void {
    // Ricerca per indirizzo: passo 1 le vie che somigliano, passo 2 le unita' della via scelta
    $cerca = new ListAddresses(indirizzo: 'Via Guglielmo Marconi', comune: 'Monsummano Terme', provincia: 'PT');
    $vie = $ex->dk->scanner->run($cerca, ['onProgress' => $ex->progress(...)])->getAddresses();
    printf("✓ %d vie: %s\n", count($vie), implode(' | ', array_map('trim', array_slice($vie, 0, 3))));

    if ($vie !== []) {
        $via = $ex->dk->scanner->run($cerca->withAddressValue((string) array_key_first($vie)), ['onProgress' => $ex->progress(...)]);
        $unita = iterator_to_array($ex->dk->scanner->units($via), false);
        printf("✓ %d unita' in %s\n", count($unita), trim(reset($vie)));
    }

    // Immobili da nome e cognome: passo 1 gli omonimi fra cui scegliere
    // Con un nome molto comune Sister risponde "troppi risultati": la ricerca finisce in ERROR
    // con details TOO_MANY_RESULTS e non si paga.
    $persona = new ImmobiliByName(firstName: 'Mario', lastName: 'Rossi');
    try {
        $passo1 = $ex->dk->scanner->run($persona, ['onProgress' => $ex->progress(...)]);
    } catch (ScanFailedException $e) {
        if (($e->request['details'] ?? null) === 'TOO_MANY_RESULTS') {
            echo "✓ troppi omonimi per {$persona->getFirstName()} {$persona->getLastName()}: serve un nome meno comune o il codice fiscale (TaxData)\n";

            return;
        }
        throw $e;
    }
    if ($passo1->needsSelection()) {
        foreach ($passo1->getChoices() as $i => $omonimo) {
            printf("  %d) %s %s nato il %s a %s\n", $i + 1, $omonimo->getCognome(), $omonimo->getNome(), $omonimo->getDataNascita() ?? '-', $omonimo->getLuogoNascita() ?? '-');
        }
        $scelta = $passo1->getChoices()[0] ?? null;
        if ($scelta !== null && $scelta->getValue() !== null) {
            $passo2 = $ex->dk->scanner->run($persona->withSelectedValue($scelta->getValue()), ['onProgress' => $ex->progress(...)]);
            printf("✓ %d immobili di %s %s\n", iterator_count($ex->dk->scanner->units($passo2)), $scelta->getCognome(), $scelta->getNome());
        }
    } else {
        printf("✓ un solo omonimo: %d immobili\n", iterator_count($ex->dk->scanner->units($passo1)));
    }
});
