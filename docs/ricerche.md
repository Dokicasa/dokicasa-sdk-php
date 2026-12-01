# Tipi di ricerca

<!-- GENERATO da spec/scanner.json con `composer generate`: non modificare a mano. -->

Una classe per ogni tipo, in `Dokicasa\Scanner\Request`. I parametri obbligatori vanno nel costruttore
(argomenti per nome), quelli facoltativi anche con `with...()`. Tutte le classi accettano in piu'
`withWebhook()`, `withCallback()`, `withForceRefresh()` e `withExtra([...])`.

Specifica: versione 2026-12-01.

| Classe | Tipo API | Cosa fa |
|---|---|---|
| [`Catasto`](#catasto) | `catasto` | Unita' immobiliari di una particella, con i dati catastali |
| [`ElencoImmobili`](#elencoimmobili) | `elenco-immobili` | Elenco immobili di una particella in PDF |
| [`IntestatariCatasto`](#intestataricatasto) | `intestatari-catasto` | Intestatari (proprietari) di un'unita' immobiliare |
| [`VisuraCatasto`](#visuracatasto) | `visura-catasto` | Visura catastale di un immobile in PDF |
| [`VisuraTaxData`](#visurataxdata) | `visura-tax-data` | Visura catastale per soggetto (codice fiscale o partita IVA) in PDF |
| [`TaxData`](#taxdata) | `tax-data` | Immobili intestati a un codice fiscale o a una partita IVA |
| [`IspezioneCatasto`](#ispezionecatasto) | `ispezione-catasto` | Ispezione ipotecaria su un immobile |
| [`IspezioneTaxData`](#ispezionetaxdata) | `ispezione-tax-data` | Ispezione ipotecaria su un soggetto |
| [`NotaCatasto`](#notacatasto) | `nota-catasto` | Nota di trascrizione o iscrizione su un immobile |
| [`NotaTaxData`](#notataxdata) | `nota-tax-data` | Nota di trascrizione o iscrizione su un soggetto |
| [`MappaCatasto`](#mappacatasto) | `mappa-catasto` | Estratto di mappa catastale in PDF |
| [`MappaSezioni`](#mappasezioni) | `mappa-sezioni` | Sezioni di un comune e in quale cade la particella (gratuita) |
| [`ElaboratoPlanimetrico`](#elaboratoplanimetrico) | `elaborato-planimetrico` | Elaborato planimetrico (due passi: elenco, poi documento) |
| [`SearchFiscalCode`](#searchfiscalcode) | `search-fiscal-code` | Trova il codice fiscale di una persona da nome e cognome |
| [`SearchCompany`](#searchcompany) | `search-company` | Trova un'azienda dalla ragione sociale |
| [`ImmobiliByName`](#immobilibyname) | `immobili-by-name` | Immobili di una persona da nome e cognome (passo 1: scelta dell'omonimo) |
| [`ListAddresses`](#listaddresses) | `list-addresses` | Ricerca per indirizzo (passo 1: vie trovate, passo 2: unita' della via) |
| [`BulkListAddresses`](#bulklistaddresses) | `bulk-list-addresses` | Censimento di zona (piu' vie, o proprietari degli immobili) |

## Catasto

Unita' immobiliari di una particella, con i dati catastali. `POST /api/scanner/catasto`, risultato: `UnitsResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$comune` | `comune` | string | si | Comune: nome, codice ISTAT o codice catastale (es. H501) |
| `$foglio` | `foglio` | string | si | Foglio |
| `$particella` | `particella` | string | si | Particella |
| `$searchCatastoType` | `search_catasto_type` | CatastoType | si | Fabbricati o terreni |
| `$provincia` | `provincia` | string |  | Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare) |
| `$subalterno` | `subalterno` | string |  | Subalterno |
| `$sezione` | `sezione` | string |  | Sezione censuaria, per i comuni divisi in sezioni |
| `$sezioneComune` | `sezione_comune` | string |  | Sezione del comune, per i comuni divisi in sezioni |
| `$withOwners` | `with_owners` | bool |  | Cerca anche i proprietari di ogni unita' trovata (a pagamento, per unita') |
| `$ownersMaxUnits` | `owners_max_units` | int |  | Numero massimo di unita' di cui cercare i proprietari: oltre, non parte nulla (TOO_MANY_UNITS) |

## ElencoImmobili

Elenco immobili di una particella in PDF. `POST /api/scanner/elenco-immobili`, risultato: `PdfResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$comune` | `comune` | string | si | Comune: nome, codice ISTAT o codice catastale (es. H501) |
| `$foglio` | `foglio` | string | si | Foglio |
| `$particella` | `particella` | string | si | Particella |
| `$searchCatastoType` | `search_catasto_type` | CatastoType | si | Fabbricati o terreni |
| `$provincia` | `provincia` | string |  | Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare) |
| `$subalterno` | `subalterno` | string |  | Subalterno |
| `$sezione` | `sezione` | string |  | Sezione censuaria, per i comuni divisi in sezioni |
| `$sezioneComune` | `sezione_comune` | string |  | Sezione del comune, per i comuni divisi in sezioni |

## IntestatariCatasto

Intestatari (proprietari) di un'unita' immobiliare. `POST /api/scanner/intestatari-catasto`, risultato: `OwnersResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$comune` | `comune` | string | si | Comune: nome, codice ISTAT o codice catastale (es. H501) |
| `$provincia` | `provincia` | string | si | Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare) |
| `$foglio` | `foglio` | string | si | Foglio |
| `$particella` | `particella` | string | si | Particella |
| `$searchCatastoType` | `search_catasto_type` | CatastoType | si | Fabbricati o terreni |
| `$subalterno` | `subalterno` | string |  | Subalterno |
| `$sezione` | `sezione` | string |  | Sezione censuaria, per i comuni divisi in sezioni |
| `$sezioneComune` | `sezione_comune` | string |  | Sezione del comune, per i comuni divisi in sezioni |

## VisuraCatasto

Visura catastale di un immobile in PDF. `POST /api/scanner/visura-catasto`, risultato: `PdfResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$comune` | `comune` | string | si | Comune: nome, codice ISTAT o codice catastale (es. H501) |
| `$provincia` | `provincia` | string | si | Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare) |
| `$foglio` | `foglio` | string | si | Foglio |
| `$particella` | `particella` | string | si | Particella |
| `$tipoVisura` | `tipo_visura` | TipoVisura | si | Tipo di visura |
| `$subalterno` | `subalterno` | string |  | Subalterno |
| `$searchCatastoType` | `search_catasto_type` | CatastoType |  | Fabbricati o terreni |
| `$enableMultiStep` | `enable_multi_step` | bool |  | Se la particella e' cambiata, chiede di scegliere invece di fallire (needs_selection) |
| `$selectedValue` | `selected_value` | string |  | Passo 2: il valore scelto fra quelli proposti |

## VisuraTaxData

Visura catastale per soggetto (codice fiscale o partita IVA) in PDF. `POST /api/scanner/visura-tax-data`, risultato: `PdfResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$provincia` | `provincia` | string | si | Sigla della provincia |
| `$tipoVisura` | `tipo_visura` | TipoVisura | si | Tipo di visura |
| `$taxCode` | `tax_code` | string | se manca `selected_value` | Codice fiscale o partita IVA |
| `$selectedValue` | `selected_value` | string |  | In alternativa al codice fiscale: il value di una riga di search-fiscal-code o search-company |
| `$comune` | `comune` | string |  | Comune |
| `$storica` | `storica` | bool |  | Visura storica (non con COMPLETA) |
| `$situazioneAl` | `situazione_al` | string |  | Situazione a una data (AAAA-MM-GG, dal 1900 a oggi) |
| `$searchCatastoType` | `search_catasto_type` | SubjectCatastoType |  | Fabbricati, terreni o entrambi |

## TaxData

Immobili intestati a un codice fiscale o a una partita IVA. `POST /api/scanner/tax-data`, risultato: `UnitsResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$taxCode` | `tax_code` | string | si | Codice fiscale (16 caratteri) o partita IVA (11 cifre) |
| `$provincia` | `provincia` | string |  | Sigla della provincia, per limitare la ricerca |
| `$comune` | `comune` | string |  | Comune (con il nome serve anche la provincia) |
| `$searchCatastoType` | `search_catasto_type` | SubjectCatastoType |  | Fabbricati, terreni o entrambi |

## IspezioneCatasto

Ispezione ipotecaria su un immobile. `POST /api/scanner/ispezione-catasto`, risultato: `PdfResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$comune` | `comune` | string | si | Comune: nome, codice ISTAT o codice catastale (es. H501) |
| `$provincia` | `provincia` | string | si | Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare) |
| `$foglio` | `foglio` | string | si | Foglio |
| `$particella` | `particella` | string | si | Particella |
| `$subalterno` | `subalterno` | string |  | Subalterno |
| `$enableMultiStep` | `enable_multi_step` | bool |  | Se la particella e' cambiata, chiede di scegliere invece di fallire (needs_selection) |
| `$selectedValue` | `selected_value` | string |  | Passo 2: il valore scelto fra quelli proposti |

## IspezioneTaxData

Ispezione ipotecaria su un soggetto. `POST /api/scanner/ispezione-tax-data`, risultato: `PdfResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$taxCode` | `tax_code` | string | si | Codice fiscale o partita IVA |
| `$comune` | `comune` | string | si | Comune, per trovare la conservatoria |
| `$provincia` | `provincia` | string | si | Sigla della provincia, per trovare la conservatoria |

## NotaCatasto

Nota di trascrizione o iscrizione su un immobile. `POST /api/scanner/nota-catasto`, risultato: `PdfResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$comune` | `comune` | string | si | Comune: nome, codice ISTAT o codice catastale (es. H501) |
| `$provincia` | `provincia` | string | si | Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare) |
| `$foglio` | `foglio` | string | si | Foglio |
| `$particella` | `particella` | string | si | Particella |
| `$numeroRegistroParticolare` | `numero_registro_particolare` | string | si | Numero di registro particolare |
| `$annoRegistro` | `anno_registro` | string | si | Anno di registro |
| `$tipoNota` | `tipo_nota` | TipoNota | si | Tipo di nota |
| `$searchCatastoType` | `search_catasto_type` | CatastoType | si | Fabbricati o terreni |
| `$subalterno` | `subalterno` | string |  | Subalterno |
| `$enableMultiStep` | `enable_multi_step` | bool |  | Se la particella e' cambiata, chiede di scegliere invece di fallire (needs_selection) |
| `$selectedValue` | `selected_value` | string |  | Passo 2: il valore scelto fra quelli proposti |

## NotaTaxData

Nota di trascrizione o iscrizione su un soggetto. `POST /api/scanner/nota-tax-data`, risultato: `PdfResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$taxData` | `tax_data` | string | si | Codice fiscale o partita IVA |
| `$comune` | `comune` | string | si | Comune |
| `$provincia` | `provincia` | string | si | Sigla della provincia |
| `$numeroRegistroParticolare` | `numero_registro_particolare` | string | si | Numero di registro particolare |
| `$annoRegistro` | `anno_registro` | string | si | Anno di registro |
| `$tipoNota` | `tipo_nota` | TipoNota | si | Tipo di nota |

## MappaCatasto

Estratto di mappa catastale in PDF. `POST /api/scanner/mappa-catasto`, risultato: `PdfResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$comune` | `comune` | string | si | Comune: nome, codice ISTAT o codice catastale (es. H501) |
| `$provincia` | `provincia` | string | si | Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare) |
| `$foglio` | `foglio` | string | si | Foglio |
| `$particella` | `particella` | string | si | Particella |
| `$tipoRichiesta` | `tipo_richiesta` | MappaTipoRichiesta | si | Mappa attuale o storica |
| `$tipoFoglio` | `tipo_foglio` | TipoFoglio | si | Foglio intero o mappe limitrofe |
| `$formato` | `formato` | FormatoMappa | si | Formato (A4 non ammesso con il foglio intero) |
| `$subalterno` | `subalterno` | string |  | Subalterno |
| `$sezione` | `sezione` | string |  | Sezione |

## MappaSezioni

Sezioni di un comune e in quale cade la particella (gratuita). `POST /api/scanner/mappa-sezioni`, risultato: `SectionsResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$comune` | `comune` | string | si | Comune: nome, codice ISTAT o codice catastale (es. H501) |
| `$provincia` | `provincia` | string | si | Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare) |
| `$foglio` | `foglio` | string | si | Foglio |
| `$particella` | `particella` | string | si | Particella |
| `$subalterno` | `subalterno` | string |  | Subalterno |

## ElaboratoPlanimetrico

Elaborato planimetrico (due passi: elenco, poi documento). `POST /api/scanner/elaborato-planimetrico`, risultato: `PdfResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$comune` | `comune` | string | si | Comune: nome, codice ISTAT o codice catastale (es. H501) |
| `$provincia` | `provincia` | string | si | Sigla della provincia (es. RM). TN e BZ non sono coperte (catasto tavolare) |
| `$foglio` | `foglio` | string | si | Foglio |
| `$particella` | `particella` | string | si | Particella |
| `$subalterno` | `subalterno` | string |  | Subalterno |
| `$elaboratoPlanimetrico` | `elaborato_planimetrico` | string |  | Passo 2: l'elaborato scelto dall'elenco del passo 1 |
| `$formato` | `formato` | FormatoElaborato | con `elaborato_planimetrico` | Formato (passo 2) |
| `$tipoRichiesta` | `tipo_richiesta` | ElaboratoTipoRichiesta | con `elaborato_planimetrico` | Cosa chiedere (passo 2) |

## SearchFiscalCode

Trova il codice fiscale di una persona da nome e cognome. `POST /api/scanner/search-fiscal-code`, risultato: `PeopleResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$firstName` | `first_name` | string | si | Nome |
| `$lastName` | `last_name` | string | si | Cognome |
| `$provincia` | `provincia` | string |  | Sigla della provincia (senza: tutta Italia) |
| `$birthDate` | `birth_date` | string |  | Data di nascita (AAAA-MM-GG) |

## SearchCompany

Trova un'azienda dalla ragione sociale. `POST /api/scanner/search-company`, risultato: `CompaniesResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$companyName` | `company_name` | string | si | Ragione sociale |
| `$provincia` | `provincia` | string |  | Sigla della provincia |

## ImmobiliByName

Immobili di una persona da nome e cognome (passo 1: scelta dell'omonimo). `POST /api/scanner/immobili-by-name`, risultato: `UnitsResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$firstName` | `first_name` | string | si | Nome |
| `$lastName` | `last_name` | string | si | Cognome |
| `$selectedValue` | `selected_value` | string |  | Passo 2: il value dell'omonimo scelto |
| `$searchCatastoType` | `search_catasto_type` | SubjectCatastoType |  | Fabbricati, terreni o entrambi |

## ListAddresses

Ricerca per indirizzo (passo 1: vie trovate, passo 2: unita' della via). `POST /api/scanner/list-addresses`, risultato: `UnitsResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$indirizzo` | `indirizzo` | string | si | Via o piazza |
| `$comune` | `comune` | string | si | Comune |
| `$provincia` | `provincia` | string | si | Sigla della provincia |
| `$addressValue` | `address_value` | string |  | Passo 2: la chiave della via scelta fra quelle del passo 1 |
| `$numeroCivico` | `numero_civico` | string |  | Numero civico |
| `$searchCatastoType` | `search_catasto_type` | CatastoType |  | Fabbricati o terreni |
| `$withOwners` | `with_owners` | bool |  | Cerca anche i proprietari di ogni unita' trovata (a pagamento, per unita') |
| `$ownersMaxUnits` | `owners_max_units` | int |  | Numero massimo di unita' di cui cercare i proprietari: oltre, non parte nulla (TOO_MANY_UNITS) |

## BulkListAddresses

Censimento di zona (piu' vie, o proprietari degli immobili). `POST /api/scanner/bulk-list-addresses`, risultato: `UnitsResult`.

| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |
|---|---|---|---|---|
| `$searchMode` | `search_mode` | SearchMode |  | Modalita' del censimento (senza: censimento di zona semplice) |

## Valori ammessi

### CatastoType

Catasto da interrogare. `Dokicasa\Scanner\Enum\CatastoType`

| Caso | Valore | Significato |
|---|---|---|
| `Fabbricati` | `F` | Fabbricati |
| `Terreni` | `T` | Terreni |

### SubjectCatastoType

Catasto da interrogare per un soggetto. `Dokicasa\Scanner\Enum\SubjectCatastoType`

| Caso | Valore | Significato |
|---|---|---|
| `Entrambi` | `E` | Entrambi |
| `Fabbricati` | `F` | Fabbricati |
| `Terreni` | `T` | Terreni |

### TipoVisura

Tipo di visura. `Dokicasa\Scanner\Enum\TipoVisura`

| Caso | Valore | Significato |
|---|---|---|
| `Analitica` | `ANALITICA` | Analitica |
| `Sintetica` | `SINTETICA` | Sintetica |
| `Completa` | `COMPLETA` | Completa |

### TipoNota

Tipo di nota. `Dokicasa\Scanner\Enum\TipoNota`

| Caso | Valore | Significato |
|---|---|---|
| `Trascrizioni` | `TRASCRIZIONI` | Trascrizioni |
| `Iscrizioni` | `ISCRIZIONI` | Iscrizioni |
| `Annotazioni` | `ANNOTAZIONI` | Annotazioni |
| `PrivilegiAgrari` | `PRIVILEGI_AGRARI` | Privilegi agrari |
| `PrivilegiSpeciali` | `PRIVILEGI_SPECIALI` | Privilegi speciali |
| `PrivilegiMinerari` | `PRIVILEGI_MINERARI` | Privilegi minerari |

### MappaTipoRichiesta

Mappa attuale o storica. `Dokicasa\Scanner\Enum\MappaTipoRichiesta`

| Caso | Valore | Significato |
|---|---|---|
| `Attualita` | `ATTUALITA` | Attuale |
| `Storica` | `STORICA` | Storica |

### TipoFoglio

Foglio intero o mappe limitrofe. `Dokicasa\Scanner\Enum\TipoFoglio`

| Caso | Valore | Significato |
|---|---|---|
| `Intero` | `INTERO` | Foglio intero |
| `MappeLimitrofe` | `MAPPE_LIMITROFE` | Mappe limitrofe |

### FormatoMappa

Formato della mappa (A4 non ammesso con il foglio intero). `Dokicasa\Scanner\Enum\FormatoMappa`

| Caso | Valore | Significato |
|---|---|---|
| `A3` | `A3` | A3 |
| `A4` | `A4` | A4 |
| `ScalaOriginaria` | `SCALA_ORIGINARIA` | Scala originaria |

### FormatoElaborato

Formato dell'elaborato planimetrico. `Dokicasa\Scanner\Enum\FormatoElaborato`

| Caso | Valore | Significato |
|---|---|---|
| `A3` | `A3` | A3 |
| `A4` | `A4` | A4 |

### ElaboratoTipoRichiesta

Cosa chiedere dell'elaborato planimetrico. `Dokicasa\Scanner\Enum\ElaboratoTipoRichiesta`

| Caso | Valore | Significato |
|---|---|---|
| `ElencoSubalterni` | `ELENCO_SUBALTERNI` | Elenco subalterni |
| `ElaboratoPlanimetrico` | `ELABORATO_PLANIMETRICO` | Elaborato planimetrico |

### SearchMode

Modalita' del censimento. `Dokicasa\Scanner\Enum\SearchMode`

| Caso | Valore | Significato |
|---|---|---|
| `PropertyOwners` | `PROPERTY_OWNERS` | Proprietari degli immobili |
| `MultiAddress` | `MULTI_ADDRESS` | Piu' vie in una ricerca |

### ScanStatus

Stato della ricerca. `Dokicasa\ScannerRequestStatus`

| Caso | Valore | Significato |
|---|---|---|
| `Enqueued` | `ENQUEUED` | In coda |
| `Waiting` | `WAITING` | In attesa |
| `Scanning` | `SCANNING` | In corso |
| `PendingCallback` | `PENDING_CALLBACK` | In attesa del fornitore |
| `Success` | `SUCCESS` | Completata |
| `Error` | `ERROR` | Fallita |
| `Cancelled` | `CANCELLED` | Annullata (soggetto o documento non trovato) |

### OwnersLookupStatus

Stato della ricerca dei proprietari (with_owners). `Dokicasa\OwnersLookupStatus`

| Caso | Valore | Significato |
|---|---|---|
| `Pending` | `PENDING` | In attesa |
| `Running` | `RUNNING` | In corso |
| `Done` | `DONE` | Completata |
| `InsufficientFunds` | `INSUFFICIENT_FUNDS` | Credito insufficiente |
| `TooManyUnits` | `TOO_MANY_UNITS` | Troppe unita' |
| `NoUnits` | `NO_UNITS` | Nessuna unita' |
| `Error` | `ERROR` | Errore |
