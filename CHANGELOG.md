# Changelog

Le versioni seguono il [versionamento semantico](https://semver.org/lang/it/).

## 0.4.0 — 11/12/2026

Nuova ricerca **atto-compravenduto** (specifica 2026-12-11). Tutto quello che c'era prima funziona come prima.

- `Dokicasa\Scanner\Request\AttoCompravenduto` e `ScanType::AttoCompravenduto`: l'atto di una
  compravendita da mese, anno e particella. Nuovi enum `Tipologia`, `AttoStage`, `AttoUnitStatus`,
  `NotaStatus` (gli ultimi con `isFinal()` dove la specifica dichiara gli stati finali).
- Risultato tipizzato: `ScannerRequest::getAttoCompravenduto()` restituisce `AttoCompravendutoResult`
  (`getStage()`, `getFound()`, `getUnits()` subalterno -> `AttoUnit`, `getAtti()` "registro/anno" ->
  `Atto`, `getRankedBy()`, `getPdfPath()`, più `isDone()`, `getProgress()` e `getFoundAtto()`).
  Le mappe vuote che l'API manda come `[]` danno `[]`. `getPdfUrl()` funziona come per le altre
  ricerche PDF.
- `downloadDocument()` accetta anche un modello con `pdf_path` (es. un `Atto`).
- Generatore: parametri `number` (float, minimo e massimo anche decimali, `'0,5'` accettato da
  `fromArray()`), parametri `list` con regola e `maxItems` applicati a ogni elemento ("elemento 2
  ('7a'): ..."), liste di scalari e mappe di modelli nei risultati, interi con valore predefinito,
  `omit_common` (parametri comuni non inviati). I messaggi di minimo/massimo con un solo limite ora
  dicono "almeno X" / "al massimo Y".
- Gli enum con valori minuscoli si possono passare anche in maiuscolo (`'POSTO_AUTO'`).
- User-Agent `dokicasa-php/0.4.0`. 184 test, PHPStan livello max.

## 0.3.2 — 01/12/2026

- `units()` legge prima `/results` e usa le unità dentro il risultato solo se `/results` è vuoto. Prima,
  se il risultato conteneva anche le unità (in sandbox), `units()` usava quelle e con `with_owners`
  restituiva le unità senza proprietari, che stanno solo in `/results`.
- `UnitOwner::getNomeCognome()` legge anche `denominazione`: in `/results` i proprietari non hanno
  `nome_cognome`, e prima tornava null.

## 0.3.1 — 01/12/2026

- `ScannerRequest::getParcelChoices()`: le scelte di visure, ispezioni e note in più passi
  (`rows_immobili`, `rows_telematiche`), come modelli `Choice` (`getValue()`, `getLabel()`,
  `getFoglio()`, `getSubalterno()`...). `PdfResult` ha `getRowsImmobili()` e `getRowsTelematiche()`.
- Correzione della 0.3.0: il CHANGELOG diceva che `rows_immobili` non esiste. Esiste: lo restituisce
  lo spider nelle visure in più passi e l'API lo passa così com'è.
- 173 test.

## 0.3.0 — 01/12/2026

Ricerche e risposte tipizzate. Tutto quello che c'era prima funziona come prima.

- **Una classe per ogni tipo di ricerca** in `Dokicasa\Scanner\Request` (`VisuraCatasto`,
  `ListAddresses`, `TaxData`, `IntestatariCatasto`... 18 in tutto): argomenti per nome, enum per i
  valori ammessi (`TipoVisura`, `CatastoType`, `TipoNota`, `FormatoMappa`...), getter, `with...()`
  immutabili, `fromArray()` dagli array di prima. Parametri comuni: `withWebhook()`,
  `withCallback()`, `withForceRefresh()`, `withExtra()`.
- **Validazione prima della chiamata**: obbligatori, formati catastali, date, lunghezze, valori
  ammessi e combinazioni vietate (mappa A4 con foglio intero, subalterno 0 sui PDF) lanciano
  `InvalidRequestException` con `errors()` per campo. Nessuna richiesta parte, niente addebiti.
- **Modelli delle risposte** in `Dokicasa\Scanner\Model`: `ScannerRequest` (`isSuccessful()`,
  `getPdfUrl()`, `getOwners()`, `getPeople()`, `getCompanies()`, `getAddresses()`,
  `needsSelection()`, `getChoices()`, `getSections()`...), `Unit`, `Owner`, `Person`, `Company`,
  `ScanCreated`. Tolleranti: un campo strano dà null, mai un'eccezione; `raw()` e `get('a.b')` per
  il JSON intero. I numeri all'italiana (`"1.239,50"`) arrivano convertiti.
- `run()` e `create()` accettano una richiesta tipizzata (le opzioni diventano il secondo argomento)
  e restituiscono i modelli. Nuovi `find($id)`, `waitFor($id)` e `units($ricerca)`, che legge le
  unità da dove stanno (dentro il risultato o pagina per pagina da `/results`).
  `downloadDocument()` accetta anche il modello.
- I messaggi dei 422 dicono il motivo (`foglio: ...`, "Hai già effettuato una richiesta identica")
  invece di "Richiesta ... fallita con stato 422".
- Correzione: lo stato `ERROR` della ricerca dei proprietari (`with_owners`) non era riconosciuto
  come finale, e l'attesa andava avanti fino al timeout. Aggiunti `OwnersLookupStatus::Error` e
  `OwnersLookup::ERROR`.
- Classi generate dalla specifica unica del Market Scanner (`spec/scanner.json`, condivisa con gli
  altri SDK), riferimento completo in `docs/ricerche.md`, `composer generate` / `spec:pull`.
- Esempi 01-03 riscritti col nuovo stile.
- User-Agent `dokicasa-php/0.3.0`. 172 test, PHPStan livello max.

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
