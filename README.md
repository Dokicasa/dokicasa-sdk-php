![DokiCasa SDK php](https://raw.githubusercontent.com/Dokicasa/dokicasa-sdk-php/main/assets/banner.png)

<p>
  <a href="https://packagist.org/packages/dokicasa/dokicasa-php"><img alt="Packagist" src="https://img.shields.io/packagist/v/dokicasa/dokicasa-php?color=00C9B7&logo=packagist&logoColor=white&label=Packagist"></a>
  <a href="https://packagist.org/packages/dokicasa/dokicasa-php"><img alt="PHP" src="https://img.shields.io/packagist/php-v/dokicasa/dokicasa-php?color=777BB4&logo=php&logoColor=white"></a>
  <a href="https://packagist.org/packages/dokicasa/dokicasa-php"><img alt="download" src="https://img.shields.io/packagist/dt/dokicasa/dokicasa-php?color=00C9B7&label=download"></a>
  <img alt="PSR-18" src="https://img.shields.io/badge/HTTP-PSR--18-00C9B7">
  <img alt="licenza" src="https://img.shields.io/badge/licenza-MIT-00C9B7">
</p>
<p>
  <img alt="test" src="https://img.shields.io/badge/test-119%20passati-2EA44F?logo=php&logoColor=white">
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

$dk = new DokicasaClient([
    'apiKey' => getenv('DOKICASA_API_KEY'),   // se manca, l'SDK legge da solo DOKICASA_API_KEY
    'environment' => 'sandbox',               // 'production' quando sei pronto
]);

$visura = $dk->scanner->run(
    'visura-catasto',
    ['comune' => 'Roma', 'provincia' => 'RM', 'foglio' => '123', 'particella' => '45', 'tipo_visura' => 'ANALITICA'],
    ['onProgress' => fn (array $p) => printf("%s %d%%\n", $p['status'], $p['percentage'])],
);

$file = $dk->scanner->downloadDocument($visura, __DIR__ . '/visura.pdf');   // scritto a blocchi
```

`run` lancia la ricerca e aspetta che finisca. Per lanciarla e aspettarla in due momenti diversi
(es. lancio nella richiesta web, attesa in un job) usa `create` e poi `wait($id)`.

> **In produzione le ricerche costano.** Ogni `run` / `create` in produzione è una ricerca vera e
> consuma credito. L'SDK **non rilancia mai da solo una ricerca**: ritenta solo le letture.

Le risposte sono array PHP, con le stesse chiavi del JSON dell'API (vedi il
[formato dei risultati](https://docs.dokicasa.it/market-scanner#risultati)).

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

I parametri sono quelli dell'API ([elenco dei tipi](https://docs.dokicasa.it/market-scanner#tipi)).
Il tipo si passa come stringa o con l'enum `ScanType`.

```php
use Dokicasa\ScanType;

$dk->scanner->run('catasto', ['comune' => 'Roma', 'foglio' => '1', 'particella' => '2', 'search_catasto_type' => 'F']);
$dk->scanner->run(ScanType::TaxData, ['tax_code' => 'XXXXXX00X00X000X']);
$dk->scanner->run('ispezione-tax-data', ['tax_code' => $cf, 'provincia' => 'RM', 'comune' => 'Roma']);
$dk->scanner->run('mappa-catasto', [...$particella, 'tipo_richiesta' => 'ATTUALITA', 'tipo_foglio' => 'INTERO', 'formato' => 'A3']);
```

**Ricerche in più passi.** Se l'API chiede una scelta (più immobili, sezioni, omonimi), il
risultato ha `needs_selection`: si rilancia con il valore scelto.

```php
$r = $dk->scanner->run('visura-catasto', $dati + ['enable_multi_step' => true]);
if (!empty($r['result']['needs_selection'])) {
    $r = $dk->scanner->run('visura-catasto', $dati + ['selected_value' => $r['result']['rows_immobili'][0]['value']]);
}
```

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

```php
try {
    $dk->scanner->run('visura-catasto', $dati);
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
| `01-visura-catastale.php` | visura, avanzamento, download su file |
| `02-immobili-da-codice-fiscale.php` | immobili da codice fiscale, intestatari |
| `03-ricerca-in-piu-passi.php` | `needs_selection` e `selected_value` |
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
```

## Licenza

MIT, vedi [LICENSE](LICENSE).
