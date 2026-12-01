# Changelog

Le versioni seguono il [versionamento semantico](https://semver.org/lang/it/).

## 0.2.0 — 01/12/2026

- Proprietari accanto a ogni unità (`with_owners`, `owners_max_units`) per `list-addresses` e
  `catasto`: `run()` / `wait()` dopo `SUCCESS` aspettano anche `owners_lookup` finché è finale
  (stesso timeout e polling), salvo `'waitForOwners' => false`. Gli stati finali diversi da `DONE`
  non lanciano eccezioni; il timeout durante l'attesa dei proprietari lo dice nel messaggio.
  Si aspetta solo se la risposta contiene `owners_lookup` non finale: senza il campo (es.
  `list-addresses` senza `address_value`) o senza `with_owners` non cambia nulla.
- `OwnersLookup` (valore con `status`, contatori, `error`, `completedAt`, `isFinal()`, `isDone()`,
  `isRejected()`, `OwnersLookup::from()` da richiesta, risultati o webhook) ed enum `OwnersLookupStatus`.
- `ScannerResource::ownersLookup()`, `unitsWithOwners()` (unità con i proprietari, pagina dopo
  pagina) e `ownersOf()` (proprietari di una riga dei risultati).
- Webhook: `Webhook::eventType()`, `scannerRequest()`, `ownersLookup()`, `isOwnersLookupCompleted()`,
  `expectsOwnersWebhook()` per i due webhook di `with_owners` e il formato di sempre. Verifica della
  firma invariata.
- User-Agent `dokicasa-php/0.2.0`. 119 test.

## 0.1.1 — 27/11/2026

- README con banner, badge (versione, test, copertura, prove sulla sandbox) e link rapidi a documentazione, sandbox, esempi e changelog. Nessuna modifica al codice.

## 0.1.0 — 27/11/2026

Prima versione: porting PHP dell'SDK JavaScript `@dokicasa/sdk` 0.3.1, senza tempo reale.

- Client `DokicasaClient` con ambienti (`production`, `sandbox`), API key da argomento o da
  `DOKICASA_API_KEY`, User-Agent `dokicasa-php/0.1.0`.
- HTTP su PSR-18 / PSR-17 con `php-http/discovery`: funziona con Guzzle, Symfony HttpClient o altri;
  timeout applicato da solo con Guzzle e Symfony.
- Ritentativi solo sulle letture (una ricerca costa crediti), `Retry-After` rispettato e limitato,
  backoff esponenziale con jitter. Logger PSR-3 facoltativo; la API key non finisce mai in messaggi,
  log o hook.
- Ricerche del Market Scanner (`create`, `run`, `wait`, `status`, `results`, `iterateResults`,
  `filters`, `children`, `documents`, `update`, `delete`, `retry`, `exportXls`,
  `exportXlsParticelle`, `monitor`, `saveToDatabase`, `downloadDocument` in streaming su file,
  cartella o resource), controllo di Sister prima di lanciare (`checkHealth`).
- Attese con polling che rallenta da solo (2 s → 15 s, × 1.5), timeout, `onProgress`,
  annullamento con `CancellationToken` o con `onProgress` che restituisce `false`.
- Censimenti, monitoraggi, conto (wallet, movimenti, crediti), stato del servizio e catalogo prezzi.
- Eccezioni con la stessa gerarchia e la stessa mappatura degli errori dell'SDK JavaScript.
- Partner SSO: `$dk->as($utente)` con l'header `X-Dokicasa-User`.
- Webhook: `Webhook::verify` / `Webhook::parse` (HMAC-SHA256, `hash_equals`), anche con richieste PSR-7.
- 11 esempi, test PHPUnit 11 con client HTTP finto, PHPStan livello max, PSR-12.
