![DokiCasa SDK php](https://raw.githubusercontent.com/Dokicasa/dokicasa-sdk-php/main/assets/banner.png)

<p>
  <a href="https://packagist.org/packages/dokicasa/dokicasa-php"><img alt="Packagist" src="https://img.shields.io/packagist/v/dokicasa/dokicasa-php?color=00C9B7&logo=packagist&logoColor=white&label=Packagist"></a>
  <a href="https://packagist.org/packages/dokicasa/dokicasa-php"><img alt="PHP" src="https://img.shields.io/packagist/php-v/dokicasa/dokicasa-php?color=777BB4&logo=php&logoColor=white"></a>
  <a href="https://packagist.org/packages/dokicasa/dokicasa-php"><img alt="download" src="https://img.shields.io/packagist/dt/dokicasa/dokicasa-php?color=00C9B7&label=download"></a>
  <img alt="PSR-18" src="https://img.shields.io/badge/HTTP-PSR--18-00C9B7">
  <img alt="licenza" src="https://img.shields.io/badge/licenza-MIT-00C9B7">
</p>
<p>
  <img alt="test" src="https://img.shields.io/badge/test-174%20passati-2EA44F?logo=php&logoColor=white">
  <img alt="PHPStan" src="https://img.shields.io/badge/PHPStan-livello%20max-2EA44F">
  <img alt="e2e" src="https://img.shields.io/badge/e2e%20sandbox-passati-2EA44F">
  <img alt="Laravel" src="https://img.shields.io/badge/Laravel-%E2%9C%93-FF2D20?logo=laravel&logoColor=white">
  <img alt="WordPress" src="https://img.shields.io/badge/WordPress-%E2%9C%93-21759B?logo=wordpress&logoColor=white">
  <a href="https://docs.dokicasa.it/market-scanner-sdk-server"><img alt="docs" src="https://img.shields.io/badge/docs-docs.dokicasa.it-0B3B5C"></a>
</p>

**[Documentazione](https://docs.dokicasa.it/market-scanner-sdk-server)** · **[API Market Scanner](https://docs.dokicasa.it/market-scanner)** · **[Sandbox e token di prova](https://docs.dokicasa.it/market-scanner#test)** · **[Esempi](https://github.com/Dokicasa/dokicasa-sdk-php/blob/main/examples/)** · **[Changelog](https://github.com/Dokicasa/dokicasa-sdk-php/blob/main/CHANGELOG.md)**

# dokicasa/dokicasa-php

SDK PHP ufficiale del [Market Scanner](https://docs.dokicasa.it/market-scanner) di DokiCasa: catasto,
visure, ispezioni ipotecarie, censimenti di zona e monitoraggi. Lancia la ricerca, ne segue
l'avanzamento con un polling che rallenta da solo e restituisce il risultato. Ritentativi,
`Retry-After`, timeout, annullamento, errori tipizzati e verifica dei webhook sono già gestiti.

**Tutto tipizzato.** Ogni tipo di ricerca ha la sua classe (`VisuraCatasto`, `ListAddresses`,
`TaxData`...) con argomenti per nome ed enum per i valori ammessi, e ogni risposta è un modello con
i getter (`getPdfUrl()`, `getOwners()`, `getRendita()`...). L'editor suggerisce tutto, PHPStan
controlla tutto, e un parametro sbagliato si scopre **prima** della chiamata, senza spendere.

È il porting dell'SDK JavaScript [`@dokicasa/sdk`](https://docs.dokicasa.it/market-scanner-sdk):
stessi metodi, stessi nomi (camelCase), stesse regole su ritentativi ed errori.

| | |
|---|---|
| **Pacchetto** | `dokicasa/dokicasa-php` |
| **PHP** | 8.1 o successivo |
| **HTTP** | qualsiasi client PSR-18 (Guzzle, Symfony HttpClient...), trovato da solo con `php-http/discovery` |
| **Base URL** | `https://api.dokicasa.it` (produzione), `https://api-dev.dokicasa.it` (sandbox) |
| **Auth** | la tua API key, come `Authorization: Bearer` (la mette l'SDK) |

> **Prima di tutto, la sandbox.** Con `'environment' => 'sandbox'` l'SDK usa `api-dev.dokicasa.it`:
> stesse API della produzione, ma dati di esempio e nessun costo. La chiave di prova è nella pagina
> del [Market Scanner](https://docs.dokicasa.it/market-scanner#test).

## Installazione

```bash
composer require dokicasa/dokicasa-php
```

L'SDK non impone un client HTTP: serve un client PSR-18 con le sue factory PSR-17. Se nel progetto
non ce n'è già uno:

```bash
composer require guzzlehttp/guzzle            # consigliato
# oppure
composer require symfony/http-client nyholm/psr7
```

Con Guzzle o Symfony HttpClient il timeout di ogni chiamata (`timeoutMs`) lo imposta l'SDK. Con altri
client (trovati da discovery o passati in `httpClient`) il timeout va impostato sul client.

Per un plugin WordPress o un gestionale distribuito come zip: includi `vendor/` con il client scelto,
meglio se con i namespace prefissati (es. PHP-Scoper o Strauss) per non scontrarti con altri plugin.

## Avvio rapido

```php
use Dokicasa\DokicasaClient;
use Dokicasa\Scanner\Enum\TipoVisura;
use Dokicasa\Scanner\Request\VisuraCatasto;

$dk = new DokicasaClient([
    'apiKey' => getenv('DOKICASA_API_KEY'),   // se manca, l'SDK legge da solo DOKICASA_API_KEY
    'environment' => 'sandbox',               // 'production' quando sei pronto
]);

$visura = $dk->scanner->run(new VisuraCatasto(
    comune: 'Roma',
    provincia: 'RM',
    foglio: '123',
    particella: '45',
    tipoVisura: TipoVisura::Analitica,
));

if ($visura->isSuccessful()) {
    $dk->scanner->downloadDocument($visura, __DIR__ . '/visura.pdf');   // scritto a blocchi
}
```

`run` lancia la ricerca, aspetta che finisca e restituisce un modello `ScannerRequest`. Per lanciarla
e aspettarla in due momenti diversi (es. lancio nella richiesta web, attesa in un job) usa `create`
e poi `waitFor`:

```php
$created = $dk->scanner->create($richiesta);          // ScanCreated: $created->getId()
// ... più tardi, anche in un altro processo
$visura = $dk->scanner->waitFor($created->getId(), [
    'onProgress' => fn (array $p) => printf("%s %d%%\n", $p['status'], $p['percentage']),
]);
```

> **In produzione le ricerche costano.** Ogni `run` / `create` in produzione è una ricerca vera e
> consuma credito. L'SDK **non rilancia mai da solo una ricerca**: ritenta solo le letture.

Le richieste tipizzate restituiscono modelli con i getter; chi preferisce gli array può continuare a
usarli (vedi [Stile ad array](#stile-ad-array)).

## Configurazione

Di solito basta la API key. Ogni altro valore è configurabile:

```php
$dk = new DokicasaClient([
    'apiKey' => 'xxx',                        // oppure 'getToken' => fn () => leggiLaChiave()
    'environment' => 'production',            // 'production' | 'sandbox' (o Environment::Sandbox)
    'baseUrl' => 'https://api.dokicasa.it',   // sovrascrive l'ambiente (es. un tuo proxy)
    'timeoutMs' => 60000,                     // timeout di ogni chiamata (Guzzle/Symfony)
    'retry' => ['maxRetries' => 3, 'baseDelayMs' => 500, 'maxDelayMs' => 10000,
                'methods' => ['GET', 'HEAD'], 'statuses' => [408, 425, 429, 500, 502, 503, 504]],  // oppure false
    'polling' => ['intervalMs' => 2000, 'maxIntervalMs' => 15000, 'backoffFactor' => 1.5],
    'headers' => ['X-Correlation-Id' => 'abc'],
    'httpClient' => $psr18Client,             // facoltativi: altrimenti discovery
    'requestFactory' => $psr17Factory,
    'streamFactory' => $psr17Factory,
    'logger' => $psr3Logger,                  // es. Monolog, o Log::channel('dokicasa') in Laravel
    'onRequest' => fn (array $req) => ['X-Trace' => uniqid()],   // può aggiungere header
    'onResponse' => fn (array $res) => null,  // con status e durationMs
]);
```

| Opzione | Default | A cosa serve |
|---|---|---|
| `apiKey` / `getToken` | `DOKICASA_API_KEY` | Autenticazione. `getToken` viene chiamato a ogni richiesta (chiavi rinnovabili). |
| `environment` | `production` | Sceglie l'URL dell'API. |
| `retry` | 3 ritentativi sulle letture | Su rete giù, timeout, 429 e 5xx, rispettando `Retry-After` (al massimo `maxDelayMs` × 6). |
| `polling` | da 2 a 15 secondi, × 1.5 | Le attese lunghe rallentano da sole. |
| `actingUser` | — | Partner SSO: chiamate per conto di un utente ([vedi sotto](#partner-sso)). |
| `trustedHosts` | — | Host extra a cui mandare la API key sugli URL assoluti (oltre a quello del `baseUrl` e a `*.dokicasa.it`). |

La API key non compare mai nei messaggi d'errore, nei log né negli array passati a `onRequest` /
`onResponse` (l'header `Authorization` arriva come `Bearer ***`).

## Ricerche

Ogni tipo di ricerca ha la sua classe in `Dokicasa\Scanner\Request`. I parametri obbligatori vanno
nel costruttore, per nome; quelli facoltativi anche dopo, con `with...()`. **L'elenco completo, con
tutti i parametri e i valori ammessi, è in [docs/ricerche.md](docs/ricerche.md).**

| Classe | Cosa fa |
|---|---|
| `VisuraCatasto` | Visura catastale di un immobile (PDF) |
| `VisuraTaxData` | Visura per codice fiscale o partita IVA (PDF) |
| `IntestatariCatasto` | Intestatari di un'unità immobiliare |
| `Catasto` | Unità immobiliari di una particella |
| `ListAddresses` | Ricerca per indirizzo (vie, poi unità della via) |
| `TaxData` | Immobili di un codice fiscale o partita IVA |
| `ImmobiliByName` | Immobili di una persona da nome e cognome |
| `SearchFiscalCode` / `SearchCompany` | Trova una persona o un'azienda |
| `IspezioneCatasto` / `IspezioneTaxData` | Ispezione ipotecaria (PDF) |
| `NotaCatasto` / `NotaTaxData` | Nota di trascrizione o iscrizione (PDF) |
| `MappaCatasto` / `MappaSezioni` / `ElaboratoPlanimetrico` / `ElencoImmobili` | Mappe ed elaborati (PDF) |
| `BulkListAddresses` | Censimento di zona |
| `AttoCompravenduto` | Atto di una compravendita da mese, anno e particella (PDF della nota) |

```php
use Dokicasa\Scanner\Enum\{CatastoType, FormatoMappa, MappaTipoRichiesta, TipoFoglio};
use Dokicasa\Scanner\Request\{IntestatariCatasto, MappaCatasto, TaxData};

$intestatari = $dk->scanner->run(new IntestatariCatasto(
    comune: 'Roma', provincia: 'RM', foglio: '123', particella: '45',
    searchCatastoType: CatastoType::Fabbricati,
    subalterno: '7',
));
foreach ($intestatari->getOwners() as $owner) {
    echo $owner->getNomeCognome(), ' ', $owner->getQuota(), PHP_EOL;   // MARIO ROSSI 1/2
}

$immobili = $dk->scanner->run(new TaxData(taxCode: 'RSSMRA80A01H501U'));

$mappa = new MappaCatasto(
    comune: 'Roma', provincia: 'RM', foglio: '123', particella: '45',
    tipoRichiesta: MappaTipoRichiesta::Attualita,
    tipoFoglio: TipoFoglio::Intero,
    formato: FormatoMappa::A3,
);
```

**Le richieste sono immutabili.** Ogni `with...()` restituisce una copia già controllata: si può
partire da una richiesta di base e variarla.

```php
$base = new VisuraCatasto(comune: 'Roma', provincia: 'RM', foglio: '123', particella: '45', tipoVisura: TipoVisura::Analitica);
$sub7 = $base->withSubalterno('7')->withWebhook('https://tuosito.it/webhook/dokicasa');
```

Tutte le richieste hanno anche `withWebhook()`, `withCallback()`, `withForceRefresh()` e
`withExtra([...])` per un parametro nuovo dell'API che l'SDK non conosce ancora.

**Gli errori si scoprono prima di spendere.** Obbligatori mancanti, formati sbagliati (foglio,
particella, subalterno, date), valori non ammessi e combinazioni vietate (es. mappa A4 con il foglio
intero) lanciano `InvalidRequestException` nel costruttore: nessuna richiesta parte.

```php
use Dokicasa\Exception\InvalidRequestException;

try {
    $req = new VisuraCatasto(comune: 'Roma', provincia: 'RM', foglio: '12345', particella: '45', tipoVisura: 'ANALITICA');
} catch (InvalidRequestException $e) {
    $e->errors();   // ['foglio' => 'Foglio: da 1 a 4 caratteri, lettere o cifre']
}
```

Gli enum si possono passare anche come stringa (`tipoVisura: 'analitica'`): un valore sconosciuto
diventa un errore con l'elenco dei valori ammessi.

### Le risposte

`run()`, `waitFor()` e `find($id)` restituiscono un `ScannerRequest`:

| Metodo | Cosa restituisce |
|---|---|
| `getId()`, `getStatus()`, `getPercentage()`, `getCreatedAt()`, `getFinishedAt()` | i dati della ricerca (`getStatus()` è l'enum `ScannerRequestStatus`) |
| `isSuccessful()`, `isFailed()`, `isFinal()`, `isNegative()` | lo stato in una riga (`isNegative()`: nessuna formalità trovata) |
| `getPdf()`, `getPdfUrl()` | il documento delle ricerche PDF |
| `getOwners()` | gli intestatari (`IntestatariCatasto`) |
| `getPeople()` / `getCompanies()` | persone e aziende trovate (`SearchFiscalCode`, `SearchCompany`) |
| `getAddresses()` | le vie del passo 1 di `ListAddresses` |
| `needsSelection()`, `getChoices()`, `getParcelChoices()` | la scelta richiesta nelle ricerche in più passi (omonimi; immobili o note delle visure, ispezioni e note) |
| `getSections()` | le sezioni del comune (`MappaSezioni`) |
| `getAttoCompravenduto()` | avanzamento e atto trovato (`AttoCompravenduto`) |
| `getOwnersLookup()` | l'avanzamento dei proprietari (`with_owners`) |
| `raw()`, `get('campo.annidato')` | il JSON dell'API così com'è, anche i campi che l'SDK non conosce |

I modelli sono tolleranti: un campo mancante o scritto in modo inatteso dà `null`, mai un'eccezione.
I numeri arrivano già convertiti (`"1.239,50"` diventa `1239.5`).

### Le unità immobiliari

Le ricerche che trovano unità (`Catasto`, `ListAddresses`, `TaxData`, `ImmobiliByName`, censimenti)
si leggono tutte allo stesso modo, con `units()`: l'SDK le prende dal risultato o pagina per pagina
da `/results`, a seconda di dove le mette l'API.

```php
$ricerca = $dk->scanner->run(new Catasto(comune: 'Roma', foglio: '123', particella: '45', searchCatastoType: CatastoType::Fabbricati));

foreach ($dk->scanner->units($ricerca) as $unit) {
    echo $unit->getCadastralReference(), ' ', $unit->getCategoria(), ' ', $unit->getRendita(), PHP_EOL;
    // Fg. 123 Part. 45 Sub. 7 A/2 1239.5
    if ($unit->isSuppressed()) {
        continue;
    }
    foreach ($unit->getOwners() as $owner) {   // con ->withOwners(true)
        echo '  ', $owner->getNomeCognome() ?? "{$owner->getCognome()} {$owner->getNome()}", ' ', $owner->getQuota(), PHP_EOL;
    }
}
```

### Ricerche in più passi

Alcune ricerche propongono prima delle scelte: si guarda il risultato e si rilancia la stessa
richiesta con il valore scelto.

```php
// Ricerca per indirizzo: passo 1 le vie, passo 2 le unità della via scelta
$cerca = new ListAddresses(indirizzo: 'Via del Corso', comune: 'Roma', provincia: 'RM');
$vie = $dk->scanner->run($cerca)->getAddresses();        // ['53766##VIA DEL CORSO' => 'VIA DEL CORSO', ...]
$via = $dk->scanner->run($cerca->withAddressValue(array_key_first($vie))->withNumeroCivico('10'));

// Immobili da nome e cognome: passo 1 gli omonimi
$cerca = new ImmobiliByName(firstName: 'Mario', lastName: 'Rossi');
$passo1 = $dk->scanner->run($cerca);
if ($passo1->needsSelection()) {
    $scelta = $passo1->getChoices()[0];                  // Person: getCodiceFiscale(), getDataNascita(), ...
    $passo2 = $dk->scanner->run($cerca->withSelectedValue($scelta->getValue()));
}

// Visura (o ispezione, nota) con la particella cambiata: gli immobili fra cui scegliere
$visura = $dk->scanner->run($richiesta->withEnableMultiStep(true));
if ($visura->needsSelection()) {
    $scelta = $visura->getParcelChoices()[0];             // Choice: getLabel(), getFoglio(), getSubalterno()...
    $visura = $dk->scanner->run($richiesta->withSelectedValue($scelta->getValue()));
}
```

`getValue()` va rimandato identico, così com'è: l'SDK non lo tocca.

### Atto da compravenduto

Da mese, anno e particella di una vendita, la ricerca legge le visure storiche dei subalterni e
scarica la nota di trascrizione dell'atto. I dati facoltativi della vendita (categoria o tipologia,
vani, superficie, rendita, prezzo, indirizzo...) non escludono nessun subalterno: fanno solo leggere
prima quelli più simili. `subalterni` è una lista (al massimo 60), controllata elemento per elemento.

```php
use Dokicasa\Scanner\Enum\Tipologia;
use Dokicasa\Scanner\Request\AttoCompravenduto;

$ricerca = new AttoCompravenduto(
    month: 7, year: 2026,
    comune: 'Genova', provincia: 'GE', foglio: '12', particella: '345',
    tipologia: Tipologia::Appartamento,
    vani: 4.5,
    prezzo: 180000,
);

$req = $dk->scanner->run($ricerca, [
    'timeoutMs' => 30 * 60 * 1000,   // con molti subalterni ci vuole tempo
    'onProgress' => function (array $p): void { echo $p['percentage'] ?? 0, "%\n"; },
]);

$esito = $req->getAttoCompravenduto();          // AttoCompravendutoResult
if ($esito?->getFound()) {
    $atto = $esito->getFoundAtto();             // Atto: getDate(), getNotary(), getRepertorio(), getSubalterni()...
    echo $atto?->getDescription(), ' del ', $atto?->getDate(), ' notaio ', $atto?->getNotary(), PHP_EOL;
    $dk->scanner->downloadDocument($req, __DIR__ . '/atto.pdf');   // il PDF della nota
}
foreach ($esito?->getUnits() ?? [] as $subalterno => $unit) {   // AttoUnit: getStatus(), getScore(), getAtti()...
    echo $subalterno, ' ', $unit->getStatus()?->label(), PHP_EOL;
}
```

Mentre gira, `getStage()` dice la fase (`AttoStage`), `getUnitsChecked()` / `getUnitsTotal()` e
`getProgress()` l'avanzamento. `downloadDocument()` accetta anche un singolo `Atto` con il suo
`pdf_path`. Questa ricerca non accetta `force_refresh`: `withForceRefresh()` non viene inviato.

### Stile ad array

Lo stile delle versioni 0.1 e 0.2 funziona come prima: tipo e parametri dell'API, risposte array.

```php
$visura = $dk->scanner->run('visura-catasto', ['comune' => 'Roma', 'provincia' => 'RM', 'foglio' => '123', 'particella' => '45', 'tipo_visura' => 'ANALITICA']);
echo $visura['result']['pdf_path'];
```

Per passare al nuovo stile un pezzo alla volta:

| Prima | Adesso |
|---|---|
| `run('visura-catasto', [...])` | `run(new VisuraCatasto(...))` oppure `run(VisuraCatasto::fromArray([...]))` |
| `$r['status'] === 'SUCCESS'` | `$r->isSuccessful()` |
| `$r['result']['pdf_path']` | `$r->getPdfUrl()` |
| `$r['result']['intestatari']` | `$r->getOwners()` |
| `iterateResults($id)` | `units($ricerca)` |
| `get($id)` | `find($id)` |
| `wait($id)` | `waitFor($id)` |
| un modello, ma serve l'array | `$r->raw()` |

`fromArray()` accetta gli stessi array di prima e li controlla: è il modo più rapido per portare una
integrazione esistente sul nuovo stile.

**Risultati, documenti, export.**

```php
$req = $dk->scanner->get($id);                                     // richiesta completa
foreach ($dk->scanner->iterateResults($id, ['filters' => ['categoria' => ['A/2']]]) as $immobile) { /* ... */ }
$filters = $dk->scanner->filters($id)['filters'];                  // valori disponibili per i filtri
$dk->scanner->exportXls($id, ['categoria' => ['A/2']]);            // Excel per email (a pagamento)
$dk->scanner->monitor($id, ['models' => []]);                      // monitora tutto (a pagamento)
```

**Download.** `downloadDocument($richiesta, $dove)` accetta la richiesta (usa `result.pdf_path`) o
un path/URL. `$dove` può essere un file, una cartella esistente (il nome arriva dal server, ripulito
da eventuali percorsi) o una resource scrivibile; senza `$dove` restituisce lo stream PSR-7.

```php
$file = $dk->scanner->downloadDocument($visura, storage_path('visure'));   // $file->path, ->bytes, ->filename
$file = $dk->scanner->downloadDocument($visura, fopen('php://output', 'wb'));
$file = $dk->scanner->downloadDocument($visura);                           // $file->body (StreamInterface), ->saveTo(...)
```

**Prima di lanciare.** Con `'checkHealth' => true` l'SDK controlla lo stato di Sister e, se è fermo,
lancia `ServiceUnavailableException` senza creare la ricerca (e senza spendere).

**Censimento di zona e monitoraggi.**

```php
$padre = $dk->census->create('MULTI_ADDRESS')['scanner_request_id'];
$candidati = $dk->census->findAddresses(['indirizzo' => 'Via Roma', 'comune' => 'Torino', 'provincia' => 'TO']);
$dk->census->addAddress($padre, [...$via, 'address_value' => $valore, 'numero_civico' => '10']);
$dk->census->wait($padre, ['timeoutMs' => 10 * 60_000]);

$m = $dk->monitorings->fromCatasto([...$particella, 'name' => 'Cliente Rossi', 'webhook_url' => $url]);
$dk->monitorings->list(['type' => 'IMMOBILE', 'text' => 'Rossi']);
```

## Proprietari accanto a ogni unità (with_owners)

Nella ricerca per indirizzo (`list-addresses`, seconda fase con `address_value`) e in `catasto` si
possono chiedere anche i proprietari di ogni unità trovata, con due parametri:

| Parametro | | |
|---|---|---|
| `with_owners` | `bool` | Cerca gli intestatari di ogni unità. |
| `owners_max_units` | `int` 1–200 | Unità cercate al massimo. Default 100. |

La ricerca si chiude come sempre (`SUCCESS`, addebitata, primo webhook), poi il server cerca i
proprietari unità per unità; di solito arrivano entro un minuto. `run()` e `wait()` aspettano anche
loro: dopo `SUCCESS` continuano finché `owners_lookup` è finale, con lo stesso timeout e lo stesso
polling. Con `'waitForOwners' => false` si fermano a `SUCCESS`. Si aspetta solo se la risposta
contiene `owners_lookup` non finale: se il campo manca (per esempio `with_owners` nella prima fase di
`list-addresses`, senza `address_value`) si torna a `SUCCESS` come sempre.

```php
use Dokicasa\OwnersLookup;

$req = $dk->scanner->run('list-addresses', [...$via, 'address_value' => $valore, 'numero_civico' => '10',
    'with_owners' => true, 'owners_max_units' => 80]);

$owners = $dk->scanner->ownersLookup($req);          // OwnersLookup, null senza with_owners
if ($owners->isDone()) {
    echo "{$owners->done} unità con i proprietari, {$owners->reused} già vostre, {$owners->failed} non trovate";
} else {
    echo "Proprietari non cercati ({$owners->status}): {$owners->error}";   // TOO_MANY_UNITS, INSUFFICIENT_FUNDS, NO_UNITS
}

foreach ($dk->scanner->unitsWithOwners($req['id']) as ['unit' => $riga, 'owners' => $proprietari]) {
    // $proprietari = $riga['immobile']['soggetti']
}
$proprietari = $dk->scanner->ownersOf($riga);          // da una riga di results()/iterateResults()
```

`owners_lookup` (in `get()`, `run()`, `wait()` e al primo livello di `results()`) vale
`{"status":"PENDING"}` finché la ricerca è in corso, poi ha `units_total`, `done`, `reused`,
`failed`, `running`, `max_units`, `error`, `completed_at`. Stati: `PENDING` e `RUNNING` (transitori),
`DONE`, `TOO_MANY_UNITS`, `INSUFFICIENT_FUNDS`, `NO_UNITS` (finali); sono costanti di `OwnersLookup`
e casi dell'enum `OwnersLookupStatus`. Gli stati finali diversi da `DONE` non lanciano eccezioni: la
ricerca è riuscita, mancano solo i proprietari.

**Costi.** Ogni unità è addebitata al prezzo partner di `intestatari-catasto`, e solo se la
ricerca dei suoi proprietari riesce. Le unità di cui lo stesso utente ha già ottenuto i proprietari
sono gratis (`reused`). Il saldo si controlla per tutte le unità insieme: se non basta non parte
nulla (`INSUFFICIENT_FUNDS`) e per i proprietari non si paga niente; lo stesso con più unità del
limite (`TOO_MANY_UNITS`). Il limite è 100 unità di default, alzabile fino a 200 con
`owners_max_units`.

## Attese

`wait($id, $opzioni)` (e `run`) controlla lo stato finché la ricerca è `SUCCESS`, `ERROR` o
`CANCELLED`, poi restituisce la richiesta completa.

| Opzione | Default | |
|---|---|---|
| `timeoutMs` | 15 minuti | Poi `TimeoutException`. La ricerca continua lato server. |
| `onProgress` | — | Riceve `['id', 'status', 'percentage', 'source' => 'polling']`, solo quando cambia. Se restituisce `false` l'attesa si annulla. |
| `cancellation` | — | Un `CancellationToken`: controllato prima di ogni chiamata e durante le pause. |
| `throwOnFailure` | `true` | `ERROR`/`CANCELLED` lanciano `ScanFailedException`; con `false` restituisce la richiesta. |
| `maxConsecutiveErrors` | 5 | Errori di rete/5xx tollerati di fila. Un 4xx definitivo (404, 403...) chiude subito. |
| `waitForOwners` | `true` | Ricerche con `with_owners`: aspetta anche i proprietari. Con `false` restituisce a `SUCCESS`. Durante l'attesa dei proprietari `onProgress` riceve anche `owners_lookup`. |

```php
use Dokicasa\CancellationToken;

// annulla quando un flag in cache lo dice (es. l'utente ha chiuso la pagina)
$token = new CancellationToken(fn () => Cache::get("stop-{$id}") === true);
try {
    $dk->scanner->wait($id, ['cancellation' => $token]);
} catch (\Dokicasa\Exception\AbortException) {
    // la ricerca va avanti: si riprende più tardi con un nuovo wait($id)
}
```

PHP è sincrono: una chiamata HTTP già partita non si interrompe, l'annullamento scatta subito dopo.
Per le attese lunghe nelle richieste web conviene il pattern `create` → job in coda con `wait`, o i
[webhook](#webhook).

## Errori

Tutte le eccezioni estendono `Dokicasa\Exception\DokicasaException`; il codice applicativo
(es. `AMOUNT_NOT_ENOUGH`) è in `getErrorCode()` / `$e->errorCode`. Gli errori HTTP sono
`ApiException` con `status`, `body`, `method`, `url` (e `getCode()` = stato HTTP).

| Eccezione | Quando | Extra |
|---|---|---|
| `InvalidRequestException` | parametri non validi, **prima** della chiamata (niente addebiti) | `errors()`, `$e->scanType` |
| `InsufficientFundsException` | 400 `AMOUNT_NOT_ENOUGH` | `missingAmount()`, `walletBalance()`, `totalAmount()`, `checkoutLink()` |
| `CensusInProgressException` | 400 `PENDING_CENSIMENTO` | |
| `PartnerPricingRequiredException` | 403 `PARTNER_PRICING_REQUIRED` | `scannerType()` |
| `ServiceUnavailableException` | `SISTER_FORCE_BLOCK`, `SISTER_PROBLEM`, `SEARCH_FAILED`, 503, `checkHealth` | |
| `AuthenticationException` | 401 | |
| `PermissionException` | 403 | |
| `NotFoundException` | 404 | |
| `ValidationException` | 422, e il 500 "Tax Data not valid" (`INVALID_TAX_CODE`) | `fields()`, `isDuplicate()` |
| `RateLimitException` | 429 | `retryAfterSeconds()` |
| `ServerException` | altri 5xx (dopo i ritentativi) | |
| `NetworkException` | rete, DNS, TLS | |
| `TimeoutException` | chiamata HTTP o attesa scadute | |
| `AbortException` | annullata (`CancellationToken`, `onProgress` → `false`) | |
| `ScanFailedException` | ricerca finita in `ERROR` (`SCAN_FAILED`) o `CANCELLED` (`SCAN_CANCELLED`) | `$e->request` |
| `WebhookSignatureException` | firma del webhook non valida (`INVALID_SIGNATURE`) o corpo non JSON (`INVALID_PAYLOAD`) | |
| `ConfigurationException` | API key mancante, ambiente sconosciuto, nessun client HTTP | |

Il messaggio di un 422 dice già il motivo (`foglio: ...; comune: ...`, oppure "Hai già effettuato
una richiesta identica" per una ricerca doppia): si può mostrare così com'è.

```php
try {
    $dk->scanner->run(new VisuraCatasto(...));
} catch (InvalidRequestException $e) {
    return $e->errors();                          // ['foglio' => '...'], nessuna chiamata partita
} catch (InsufficientFundsException $e) {
    return "Credito insufficiente: ricarica qui {$e->checkoutLink()}";
} catch (ValidationException $e) {
    return $e->isDuplicate() ? 'Ricerca già in corso' : $e->fields();
} catch (ServiceUnavailableException) {
    return 'Catasto momentaneamente non disponibile';
}
```

## Webhook

Passa `webhook` (richiesta intera) o `callback` (compatta) nei parametri della ricerca: a fine
elaborazione DokiCasa fa un POST al tuo URL con l'header `Signature` = HMAC-SHA256 del corpo grezzo,
con chiave la tua API key. `Webhook::parse` verifica la firma (con `hash_equals`) e restituisce il JSON.

```php
use Dokicasa\Webhook;

// PHP puro
$evento = Webhook::parse(file_get_contents('php://input'), $_SERVER['HTTP_SIGNATURE'] ?? null, $apiKey);

// PSR-7 (Slim, Mezzio...): firma letta dall'header Signature
$evento = Webhook::parse($request, null, $apiKey);

// Laravel
$evento = Webhook::parse($request->getContent(), $request->header('Signature'), config('services.dokicasa.api_key'));

// solo verifica, senza eccezioni
if (!Webhook::verify($raw, $signature, $apiKey)) { http_response_code(401); exit; }
```

**Con `with_owners` arrivano due webhook**, stesso URL e stessa firma: il primo
(`"event": "scanner_completed"`) a ricerca finita, con `owners_lookup` `PENDING` e `next_webhook`
che annuncia il secondo; il secondo (`"event": "owners_lookup_completed"`) quando i proprietari sono
pronti, sempre dopo il primo. Senza `with_owners` il corpo resta `{"scanner_request": {...}}`.

```php
$evento = Webhook::parse($raw, $signature, $apiKey);
$richiesta = Webhook::scannerRequest($evento);          // ['id' => 123, 'status' => 'SUCCESS', ...]

if (Webhook::isOwnersLookupCompleted($evento)) {
    $owners = Webhook::ownersLookup($evento);           // DONE, TOO_MANY_UNITS, INSUFFICIENT_FUNDS, NO_UNITS
    foreach ($dk->scanner->unitsWithOwners($richiesta['id']) as ['unit' => $riga, 'owners' => $proprietari]) { /* ... */ }
} elseif (Webhook::expectsOwnersWebhook($evento)) {
    // ricerca pronta, i proprietari arriveranno col prossimo webhook
} else {
    // formato di sempre: ricerca conclusa
}
```

`Webhook::eventType($evento)` restituisce `scanner_completed` anche per il formato senza `event`.

La firma va calcolata sui byte **esatti** ricevuti: mai su `$request->all()` o su un JSON
ricodificato. L'invio viene ritentato sugli errori di rete: rispondi `2xx` anche ai doppioni (stesso `id`).
Esempi completi in [`examples/08-webhook-server.php`](examples/08-webhook-server.php) e
[`examples/08-webhook-laravel.php`](examples/08-webhook-laravel.php).

## Partner SSO

Un partner chiama per conto dei suoi utenti con l'header `X-Dokicasa-User`. `as()` restituisce una
copia del client (stesse opzioni, stesso client HTTP); l'originale non cambia.

```php
$agente = $dk->as(['source' => 'wikicasa', 'id' => 98765]);   // -> wikicasa:98765
$agente = $dk->as(['email' => 'mario@agenzia.it']);            // -> email:mario@agenzia.it
$agente = $dk->as('wikicasa:98765');                           // stringa già pronta
$agente->account->wallet();

// oppure fisso nella configurazione, anche con un header diverso
new DokicasaClient(['apiKey' => $k, 'actingUser' => ['email' => 'a@b.it'], 'actingUserHeader' => 'X-Partner-User']);
```

## Corrispondenza JavaScript → PHP

| JavaScript (`@dokicasa/sdk`) | PHP (`dokicasa/dokicasa-php`) |
|---|---|
| `createClient({ token })` / `new DokicasaClient({...})` | `new DokicasaClient(['apiKey' => ...])` / `DokicasaClient::create([...])` |
| `token`, `getToken` | `apiKey` (o env `DOKICASA_API_KEY`), `getToken` |
| `environment`, `baseUrl`, `retry`, `polling`, `headers`, `logger`, `onRequest`, `onResponse` | stesse chiavi (`logger` PSR-3) |
| `fetch` | `httpClient` (PSR-18) + `requestFactory` / `streamFactory` (PSR-17) |
| `timeoutMs` (client e singola chiamata) | `timeoutMs` (solo client, applicato a Guzzle/Symfony) |
| `dk.as(user)` | `$dk->as($user)` |
| `formatActingUser(user)` | `ActingUser::format($user)` |
| `ENVIRONMENTS` | `Environment::Production` / `Environment::Sandbox` (`->baseUrl()`) |
| `dk.scanner.create / run / get / status / results / filters / children / documents / update / delete / retry` | `$dk->scanner->create / run / get / status / results / filters / children / documents / update / delete / retry` |
| `for await (... of dk.scanner.iterateResults(id))` | `foreach ($dk->scanner->iterateResults($id) as ...)` (Generator) |
| `dk.scanner.exportXls / exportXlsParticelle / monitor / saveToDatabase` | stessi nomi |
| `dk.scanner.downloadDocument(req)` → `{ data, contentType, filename }` | `$dk->scanner->downloadDocument($req, $dove)` → `DownloadedFile` (`path`, `bytes`, `body`, `contentType`, `filename`) |
| `dk.scanner.wait(id, { signal, timeoutMs, onProgress, throwOnFailure, maxConsecutiveErrors, realtime })` | `$dk->scanner->wait($id, ['cancellation', 'timeoutMs', 'onProgress', 'throwOnFailure', 'maxConsecutiveErrors'])` |
| `signal: AbortSignal` | `cancellation: CancellationToken`, oppure `onProgress` che restituisce `false` |
| `create(type, params, { checkHealth, query, headers })` | stesse opzioni |
| `dk.census.create({ searchMode })` | `$dk->census->create($searchMode)` |
| `dk.census.findAddresses / addAddress / switchToOwners / wait / list / get` | stessi nomi |
| `dk.monitorings.list / ids / get / delete / renew / setNote / setWebhook / reactivateAll / fromCatasto` | stessi nomi |
| `dk.account.wallet / walletTransactions / credits / overview` | stessi nomi |
| `dk.system.health / heartbeat / services / isMarketScannerDisabled` | stessi nomi |
| `dk.http.get / post / patch / delete / request / download / url` | `$dk->http->get / post / patch / put / delete / request / json / download / url` |
| `verifyWebhookSignature({ body, signature, secret })` | `Webhook::verify($body, $signature, $secret)` |
| `parseWebhook({ body, signature, secret })` | `Webhook::parse($body, $signature, $secret)` |
| `DokicasaError`, `ApiError`, `...Error` | `DokicasaException`, `ApiException`, `...Exception` |
| `error.code` | `$e->getErrorCode()` (`getCode()` di PHP accetta solo interi) |
| `RateLimitError.retryAfterSeconds` | `RateLimitException::retryAfterSeconds()` |
| `isFinalStatus(s)`, `FINAL_STATUSES` | `ScannerRequestStatus::isFinalStatus($s)`, `ScannerRequestStatus::FINAL_STATUSES` |
| `dk.realtime`, `dk.scanner.watch`, `dk.close()`, `/react`, `/vue`, `ScanStore` | non portati: in PHP l'attesa è solo polling |

## Esempi

In [`examples/`](examples): `DOKICASA_API_KEY=... php examples/01-visura-catastale.php`
(sandbox di default, `DOKICASA_ENV=production` per la produzione, `DEBUG=1` per i log).

| | |
|---|---|
| `01-visura-catastale.php` | visura con `VisuraCatasto`, avanzamento, esito negativo, download su file |
| `02-immobili-da-codice-fiscale.php` | `TaxData` e `units()`, intestatari con `getOwners()` |
| `03-ricerca-in-piu-passi.php` | vie e unità con `ListAddresses`, omonimi con `ImmobiliByName`, troppi risultati |
| `04-censimento-di-zona.php` | censimento completo, risultati pagina per pagina |
| `05-monitoraggi.php` | monitoraggio da dati catastali, nota, elenco, rimozione |
| `06-gestione-errori.php` | ogni eccezione con il messaggio da mostrare |
| `08-webhook-server.php`, `08-webhook-laravel.php` | ricezione e verifica dei webhook |
| `09-partner-sso.php` | chiamate per conto di un utente |
| `10-risultati-ed-export.php` | filtri, risultati, documenti, export (a pagamento con `CON_COSTI=1`) |
| `11-prezzi-e-stato-servizio.php` | catalogo prezzi, stato di Sister, saldo, `checkHealth` |
| `12-annullamento-e-ripresa.php` | annullare un'attesa e riprenderla |

## Sviluppo

```bash
composer install                         # per lo sviluppo serve PHP 8.2+ (PHPUnit 11)
vendor/bin/phpunit                       # test unitari (client HTTP finto, nessuna chiamata vera)
vendor/bin/phpstan                       # livello max
vendor/bin/php-cs-fixer fix --dry-run    # PSR-12
DOKICASA_E2E_API_KEY=... vendor/bin/phpunit --testsuite e2e   # facoltativo, solo sandbox
composer check                           # tutto insieme, come prima di un rilascio
```

**Classi generate.** Enum, richieste e modelli in `src/Scanner/{Enum,Request,Model}` e
[docs/ricerche.md](docs/ricerche.md) sono generati da `spec/scanner.json`, la specifica del Market
Scanner condivisa da tutti gli SDK DokiCasa (la stessa è su
[docs.dokicasa.it/sdk/spec/scanner.json](https://docs.dokicasa.it/sdk/spec/scanner.json)). Non si
modificano a mano: la logica sta in `AbstractScanRequest`, `AbstractModel` e nei trait di
`src/Scanner/Model/Concerns`.

```bash
composer spec:pull       # scarica l'ultima specifica
composer generate        # rigenera classi e docs/ricerche.md
```

Un test fallisce se le classi non corrispondono alla specifica.

## Licenza

MIT, vedi [LICENSE](LICENSE).
