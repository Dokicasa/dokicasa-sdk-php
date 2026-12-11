<?php

declare(strict_types=1);

namespace Dokicasa\Resource;

use Dokicasa\CancellationToken;
use Dokicasa\Config;
use Dokicasa\DownloadedFile;
use Dokicasa\Exception\AbortException;
use Dokicasa\Exception\ApiException;
use Dokicasa\Exception\DokicasaException;
use Dokicasa\Exception\ScanFailedException;
use Dokicasa\Exception\ServiceUnavailableException;
use Dokicasa\Exception\TimeoutException;
use Dokicasa\Http\HttpClient;
use Dokicasa\OwnersLookup;
use Dokicasa\Scanner\Model\AbstractModel;
use Dokicasa\Scanner\Model\ScanCreated;
use Dokicasa\Scanner\Model\ScannerRequest;
use Dokicasa\Scanner\Model\Unit;
use Dokicasa\Scanner\Request\ScanRequest;
use Dokicasa\ScannerRequestStatus;
use Dokicasa\ScanType;

/**
 * Ricerche del Market Scanner: lancio, attesa, risultati, documenti, export, monitoraggio.
 *
 * @phpstan-import-type RequestOptions from HttpClient
 *
 * @phpstan-type CreateScanOptions array{
 *     query?: array<array-key, mixed>|null,
 *     headers?: array<string, string>,
 *     checkHealth?: bool,
 *     cancellation?: CancellationToken|null,
 * }
 * @phpstan-type ProgressEvent array{id: int, status: string, percentage: int|float, source: 'polling', owners_lookup?: array<array-key, mixed>}
 * @phpstan-type WaitOptions array{
 *     timeoutMs?: int,
 *     waitForOwners?: bool,
 *     onProgress?: (callable(ProgressEvent): mixed)|null,
 *     throwOnFailure?: bool,
 *     maxConsecutiveErrors?: int,
 *     cancellation?: CancellationToken|null,
 * }
 * @phpstan-type RunOptions array{
 *     query?: array<array-key, mixed>|null,
 *     headers?: array<string, string>,
 *     checkHealth?: bool,
 *     cancellation?: CancellationToken|null,
 *     timeoutMs?: int,
 *     waitForOwners?: bool,
 *     onProgress?: (callable(ProgressEvent): mixed)|null,
 *     throwOnFailure?: bool,
 *     maxConsecutiveErrors?: int,
 * }
 */
final class ScannerResource
{
    /** Attesa massima di default: 15 minuti. */
    public const DEFAULT_WAIT_TIMEOUT_MS = 15 * 60_000;

    public function __construct(
        private readonly HttpClient $http,
        private readonly Config $config,
    ) {
    }

    /**
     * Lancia una ricerca. Non aspetta il risultato: usa run() o waitFor().
     * Una ricerca costa crediti: non viene mai ritentata in automatico.
     *
     * Due modi di chiamarla:
     * - con una richiesta tipizzata, `create(new VisuraCatasto(...), $options)`: torna ScanCreated;
     * - con tipo e array, `create('visura-catasto', [...], $options)`: torna l'array dell'API.
     *
     * @param array<string, mixed> $params con una richiesta tipizzata: le opzioni
     * @param CreateScanOptions $options
     *
     * @return ($type is ScanRequest ? ScanCreated : array<array-key, mixed>)
     */
    public function create(ScanRequest|ScanType|string $type, array $params = [], array $options = []): array|ScanCreated
    {
        if ($type instanceof ScanRequest) {
            /** @var CreateScanOptions $params */
            return ScanCreated::fromArray($this->create($type->type(), $type->toArray(), $params));
        }
        $type = $type instanceof ScanType ? $type->value : $type;
        if ($options['checkHealth'] ?? false) {
            $this->assertAvailable($type, $options['cancellation'] ?? null);
        }

        return $this->http->json('POST', '/api/scanner/' . rawurlencode($type), $params, [
            'query' => $options['query'] ?? null,
            'headers' => $options['headers'] ?? [],
            'cancellation' => $options['cancellation'] ?? null,
            'retry' => false,
        ]);
    }

    /**
     * Lancia la ricerca e aspetta il risultato finale (polling con intervalli crescenti).
     *
     * Con `'with_owners' => true` nei parametri (list-addresses con address_value, catasto)
     * l'attesa prosegue dopo SUCCESS finche' anche i proprietari di ogni unita' sono pronti,
     * salvo `'waitForOwners' => false` nelle opzioni. Si aspetta solo se la risposta contiene
     * `owners_lookup` non finale: senza il campo si torna a SUCCESS come sempre.
     *
     * Con una richiesta tipizzata, `run(new VisuraCatasto(...), $options)`, torna il modello
     * ScannerRequest; con tipo e array torna l'array dell'API.
     *
     * @param array<string, mixed> $params con una richiesta tipizzata: le opzioni
     * @param RunOptions $options
     *
     * @return ($type is ScanRequest ? ScannerRequest : array<array-key, mixed>)
     */
    public function run(ScanRequest|ScanType|string $type, array $params = [], array $options = []): array|ScannerRequest
    {
        if ($type instanceof ScanRequest) {
            /** @var RunOptions $params */
            return ScannerRequest::fromArray($this->run($type->type(), $type->toArray(), $params));
        }
        $created = $this->create($type, $params, $options);
        $id = $created['scanner_request_id'] ?? null;
        if (!is_int($id) && !(is_string($id) && ctype_digit($id))) {
            throw new DokicasaException('Risposta senza scanner_request_id: impossibile seguire la ricerca', 'UNEXPECTED_RESPONSE');
        }

        return $this->wait((int) $id, $options);
    }

    /**
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function get(int $id, array $options = []): array
    {
        return $this->http->json('GET', "/api/scanner-request/{$id}", null, $options);
    }

    /**
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed> {id, status, percentage, children?}
     */
    public function status(int $id, array $options = []): array
    {
        return $this->http->json('GET', "/api/scanner-request/{$id}/status", null, $options);
    }

    /**
     * Una pagina di risultati strutturati (immobili, soggetti).
     *
     * @param array{page?: int, per_page?: int, include_soppressi?: bool, filters?: array<string, mixed>} $query
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed> {data, current_page, last_page, total, ...}
     */
    public function results(int $id, array $query = [], array $options = []): array
    {
        $options['query'] = $query;

        return $this->http->json('GET', "/api/scanner-request/{$id}/results", null, $options);
    }

    /**
     * Tutti i risultati, pagina dopo pagina: `foreach ($dk->scanner->iterateResults($id) as $row)`.
     *
     * @param array{page?: int, per_page?: int, include_soppressi?: bool, filters?: array<string, mixed>} $query
     * @param RequestOptions $options
     *
     * @return \Generator<int, mixed>
     */
    public function iterateResults(int $id, array $query = [], array $options = []): \Generator
    {
        for ($page = $query['page'] ?? 1; ; $page++) {
            $res = $this->results($id, ['page' => $page] + $query, $options);
            $data = isset($res['data']) && is_array($res['data']) ? $res['data'] : [];
            foreach ($data as $row) {
                yield $row;
            }
            $lastPage = isset($res['last_page']) && is_numeric($res['last_page']) ? (int) $res['last_page'] : 0;
            if ($lastPage === 0 || $page >= $lastPage || $data === []) {
                return;
            }
        }
    }

    /**
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed> {filters}
     */
    public function filters(int $id, array $options = []): array
    {
        return $this->http->json('GET', "/api/scanner-request/{$id}/filters", null, $options);
    }

    /**
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function children(int $id, array $options = []): array
    {
        return $this->http->json('GET', "/api/scanner-request/{$id}/children", null, $options);
    }

    /**
     * @param array{type?: string} $query
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function documents(int $id, array $query = [], array $options = []): array
    {
        $options['query'] = $query;

        return $this->http->json('GET', "/api/scanner-request/{$id}/documents", null, $options);
    }

    /**
     * Censimenti: passa alla modalita' intestatari (PROPERTY_OWNERS).
     *
     * @param array{search_mode?: 'PROPERTY_OWNERS'|null} $data
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function update(int $id, array $data, array $options = []): array
    {
        return $this->http->json('PATCH', "/api/scanner-request/{$id}", $data, $options);
    }

    /**
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function delete(int $id, array $options = []): array
    {
        return $this->http->json('DELETE', "/api/scanner-request/{$id}", null, $options);
    }

    /**
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function retry(int $id, array $options = []): array
    {
        return $this->http->json('POST', "/api/scanner-request/{$id}/retry", [], ['retry' => false] + $options);
    }

    /**
     * Export Excel dei risultati, inviato per email (a pagamento).
     *
     * @param array<string, mixed> $filters
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function exportXls(int $id, array $filters = [], array $options = []): array
    {
        return $this->http->json('POST', "/api/scanner-request/{$id}/export-xls", $filters, ['retry' => false] + $options);
    }

    /**
     * Export Excel per particella, inviato per email (a pagamento).
     *
     * @param array<string, mixed> $filters
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function exportXlsParticelle(int $id, array $filters = [], array $options = []): array
    {
        return $this->http->json('POST', "/api/scanner-request/{$id}/export-xls-particelle", $filters, ['retry' => false] + $options);
    }

    /**
     * Mette in monitoraggio immobili o soggetti della ricerca (a pagamento). `models: []` = tutti.
     *
     * @param array{models: list<array{model_name: 'IMMOBILE'|'SOGGETTO', model_id: int}>, name?: string, note?: string, is_from_censimento?: bool} $data
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed> {total_models}
     */
    public function monitor(int $id, array $data, array $options = []): array
    {
        return $this->http->json('POST', "/api/scanner-request/{$id}/monitor", $data, ['retry' => false] + $options);
    }

    /**
     * Salva immobili o soggetti nel proprio archivio.
     *
     * @param list<array{model_name: 'IMMOBILE'|'SOGGETTO', model_id: int}> $models
     * @param RequestOptions $options
     *
     * @return array<array-key, mixed>
     */
    public function saveToDatabase(int $id, array $models, array $options = []): array
    {
        return $this->http->json('POST', "/api/scanner-request/{$id}/saving-database", ['models' => $models], ['retry' => false] + $options);
    }

    /**
     * Scarica il PDF di una ricerca documentale (da result.pdf_path o da un path/URL).
     *
     * Accetta anche un modello con pdf_path proprio: AttoCompravendutoResult o un singolo Atto
     * della ricerca atto-compravenduto.
     *
     * @param ScannerRequest|AbstractModel|array<array-key, mixed>|string $requestOrPath la richiesta (da run/find/get), un modello con pdf_path o il path
     * @param string|resource|null $to file, cartella esistente, resource, o null per lo stream
     * @param RequestOptions $options
     */
    public function downloadDocument(ScannerRequest|AbstractModel|array|string $requestOrPath, mixed $to = null, array $options = []): DownloadedFile
    {
        if ($requestOrPath instanceof ScannerRequest) {
            $requestOrPath = $requestOrPath->raw();
        } elseif ($requestOrPath instanceof AbstractModel) {
            $requestOrPath = $requestOrPath->get('pdf_path') ?? '';
        }
        $path = $requestOrPath;
        if (is_array($requestOrPath)) {
            $result = $requestOrPath['result'] ?? null;
            $path = is_array($result) ? ($result['pdf_path'] ?? null) : null;
        }
        if (!is_string($path) || $path === '') {
            throw new DokicasaException('La richiesta non ha un documento da scaricare (result.pdf_path vuoto)', 'NO_DOCUMENT');
        }

        return $this->http->download($path, $to, $options);
    }

    /**
     * Aspetta che la ricerca arrivi a uno stato finale e restituisce la richiesta completa.
     *
     * Polling con intervalli crescenti (default da 2 a 15 secondi, fattore 1.5). Errori di rete
     * e 5xx passeggeri sono tollerati fino a maxConsecutiveErrors; un 4xx definitivo chiude subito.
     *
     * Opzioni: timeoutMs (default 15 minuti), onProgress (restituire false annulla l'attesa),
     * throwOnFailure (default true: ERROR/CANCELLED lanciano ScanFailedException),
     * maxConsecutiveErrors (default 5), cancellation (CancellationToken),
     * waitForOwners (default true).
     *
     * Ricerche con `with_owners`: dopo SUCCESS, se `owners_lookup` non e' ancora finale
     * (PENDING/RUNNING), l'attesa continua con lo stesso timeout e lo stesso polling finche'
     * arriva a DONE, TOO_MANY_UNITS, INSUFFICIENT_FUNDS o NO_UNITS (nessuna eccezione: la
     * ricerca e' riuscita, lo stato dei proprietari si legge con ownersLookup()). Con
     * `waitForOwners` false restituisce gia' a SUCCESS.
     *
     * Annullare o scadere l'attesa non ferma la ricerca: va avanti lato server e si riprende
     * con un nuovo wait($id).
     *
     * @param WaitOptions $options
     *
     * @return array<array-key, mixed>
     *
     * @throws ScanFailedException|TimeoutException|AbortException|ApiException
     */
    public function wait(int $id, array $options = []): array
    {
        $poll = $this->config->polling;
        $timeoutMs = $options['timeoutMs'] ?? self::DEFAULT_WAIT_TIMEOUT_MS;
        $maxErrors = $options['maxConsecutiveErrors'] ?? 5;
        $throwOnFailure = $options['throwOnFailure'] ?? true;
        $onProgress = $options['onProgress'] ?? null;
        $cancellation = $options['cancellation'] ?? null;
        $waitForOwners = $options['waitForOwners'] ?? true;
        $requestOptions = ['cancellation' => $cancellation];
        // dopo SUCCESS, in attesa dei proprietari: si legge la richiesta completa invece dello stato
        $waitingOwners = false;

        $deadline = $this->http->now() + $timeoutMs;
        $interval = $poll['intervalMs'];
        $errors = 0;
        $lastProgress = null;

        while (true) {
            $cancellation?->throwIfCancelled();
            try {
                if ($waitingOwners) {
                    $request = $this->get($id, $requestOptions);
                    $errors = 0;
                    $owners = OwnersLookup::from($request);
                    $ownersRaw = $owners?->toArray() ?? ['status' => OwnersLookup::PENDING];
                    $key = 'owners:' . json_encode($ownersRaw);
                    if ($key !== $lastProgress) {
                        $lastProgress = $key;
                        $event = ['id' => $id, 'status' => is_string($request['status'] ?? null) ? $request['status'] : 'SUCCESS', 'percentage' => 100, 'source' => 'polling', 'owners_lookup' => $ownersRaw];
                        if ($onProgress !== null && $onProgress($event) === false) {
                            throw new AbortException('Attesa annullata da onProgress');
                        }
                    }
                    if ($owners !== null && $owners->isFinal()) {
                        return $request;
                    }
                } else {
                    $info = $this->status($id, $requestOptions);
                    $errors = 0;
                    $status = is_string($info['status'] ?? null) ? $info['status'] : '';
                    $percentage = $info['percentage'] ?? 0;
                    $percentage = is_int($percentage) || is_float($percentage) ? $percentage : (is_numeric($percentage) ? (float) $percentage : 0);

                    // avanzamenti uguali consecutivi non si ripetono
                    $key = $status . ':' . $percentage;
                    if ($key !== $lastProgress) {
                        $lastProgress = $key;
                        if ($onProgress !== null && $onProgress(['id' => $id, 'status' => $status, 'percentage' => $percentage, 'source' => 'polling']) === false) {
                            throw new AbortException('Attesa annullata da onProgress');
                        }
                    }

                    if (ScannerRequestStatus::isFinalStatus($status)) {
                        $request = $this->get($id, $requestOptions);
                        if (($request['status'] ?? null) === 'SUCCESS') {
                            $owners = OwnersLookup::from($request);
                            // si aspetta solo se il server ha messo owners_lookup non finale:
                            // senza il campo (es. list-addresses senza address_value) si torna subito
                            if (!$waitForOwners || $owners === null || $owners->isFinal()) {
                                return $request;
                            }
                            // ricerca finita, proprietari ancora in arrivo: si continua ad aspettare
                            $waitingOwners = true;
                            $lastProgress = 'owners:' . json_encode($owners->toArray());
                        } elseif (!$throwOnFailure) {
                            return $request;
                        } else {
                            /** @var array<string, mixed> $request */
                            throw new ScanFailedException($request);
                        }
                    }
                }
            } catch (AbortException|ScanFailedException $e) {
                throw $e;
            } catch (ApiException $e) {
                // 4xx definitivi (es. richiesta di un altro utente, inesistente): inutile insistere
                if ($e->status < 500 && $e->status !== 408 && $e->status !== 429) {
                    throw $e;
                }
                $this->countError($id, $e, ++$errors, $maxErrors);
            } catch (DokicasaException $e) {
                $this->countError($id, $e, ++$errors, $maxErrors);
            }

            $this->sleepOrTimeout($id, $deadline, $timeoutMs, $interval, $cancellation, $waitingOwners);
        }
    }

    /**
     * Pausa prima del prossimo controllo, con il polling che rallenta da solo; TimeoutException
     * se la pausa supererebbe la scadenza.
     */
    private function sleepOrTimeout(int $id, float $deadline, int $timeoutMs, int &$interval, ?CancellationToken $cancellation, bool $waitingOwners): void
    {
        $poll = $this->config->polling;
        $delay = $interval;
        $interval = min((int) round($interval * $poll['backoffFactor']), $poll['maxIntervalMs']);
        $left = (int) ceil($deadline - $this->http->now());
        if ($left <= 0 || $delay >= $left) {
            if ($left > 0) {
                $this->http->sleep($left, $cancellation);
            }
            $message = $waitingOwners
                ? "La ricerca #%d e' conclusa ma i proprietari non sono arrivati entro %d secondi"
                : "La ricerca #%d non si e' conclusa entro %d secondi";
            throw new TimeoutException(sprintf($message, $id, (int) round($timeoutMs / 1000)));
        }
        $this->http->sleep($delay, $cancellation);
    }

    /**
     * Una ricerca, come modello con i getter.
     *
     * @param RequestOptions $options
     */
    public function find(int $id, array $options = []): ScannerRequest
    {
        return ScannerRequest::fromArray($this->get($id, $options));
    }

    /**
     * Aspetta la fine di una ricerca lanciata con create() e la restituisce come modello.
     * Stesse opzioni di wait() (timeoutMs, onProgress, waitForOwners, ...).
     *
     * @param WaitOptions $options
     *
     * @throws ScanFailedException|TimeoutException|AbortException|ApiException
     */
    public function waitFor(int|ScanCreated $id, array $options = []): ScannerRequest
    {
        if ($id instanceof ScanCreated) {
            $id = $id->getId() ?? throw new DokicasaException('Risposta senza scanner_request_id: impossibile seguire la ricerca', 'UNEXPECTED_RESPONSE');
        }

        return ScannerRequest::fromArray($this->wait($id, $options));
    }

    /**
     * Tutte le unita' immobiliari trovate da una ricerca (catasto, list-addresses, tax-data,
     * immobili-by-name, censimenti), come modelli Unit con i proprietari se cercati:
     *
     * ```php
     * foreach ($dk->scanner->units($ricerca) as $unit) {
     *     echo $unit->getCadastralReference(), ' ', $unit->getCategoria(), ' ', $unit->getRendita();
     * }
     * ```
     *
     * Le legge pagina per pagina da /results, con i proprietari se cercati (with_owners); se
     * /results e' vuoto usa quelle dentro il risultato. Chi integra non deve saperlo.
     *
     * @param array{per_page?: int, include_soppressi?: bool, filters?: array<string, mixed>} $query
     * @param RequestOptions $options
     *
     * @return \Generator<int, Unit>
     */
    public function units(int|ScannerRequest $request, array $query = [], array $options = []): \Generator
    {
        $model = $request instanceof ScannerRequest ? $request : $this->find($request, $options);
        // /results e' la fonte completa (con with_owners i proprietari stanno solo li', in
        // immobile.soggetti); le unita' nel risultato servono solo se /results e' vuoto.
        $yielded = 0;
        $id = $model->getId();
        if ($id !== null) {
            foreach ($this->iterateResults($id, $query, $options) as $row) {
                if (is_array($row)) {
                    $yielded++;
                    yield Unit::fromArray($row);
                }
            }
        }
        if ($yielded === 0) {
            yield from $model->getInlineUnits();
        }
    }

    /**
     * Stato dei proprietari (`owners_lookup`) da una richiesta (get/run/wait) o da una pagina
     * di results(). null se la ricerca non aveva `with_owners`.
     *
     * @param array<array-key, mixed> $requestOrResults
     */
    public function ownersLookup(array $requestOrResults): ?OwnersLookup
    {
        return OwnersLookup::from($requestOrResults);
    }

    /**
     * Le unita' della ricerca con i loro proprietari, pagina dopo pagina:
     * `foreach ($dk->scanner->unitsWithOwners($id) as ['unit' => $riga, 'owners' => $proprietari])`.
     *
     * @param array{page?: int, per_page?: int, include_soppressi?: bool, filters?: array<string, mixed>} $query
     * @param RequestOptions $options
     *
     * @return \Generator<int, array{unit: array<array-key, mixed>, owners: list<array<array-key, mixed>>}>
     */
    public function unitsWithOwners(int $id, array $query = [], array $options = []): \Generator
    {
        foreach ($this->iterateResults($id, $query, $options) as $row) {
            if (is_array($row)) {
                yield ['unit' => $row, 'owners' => $this->ownersOf($row)];
            }
        }
    }

    /**
     * Proprietari di una riga di results() (`immobile.soggetti`; accetta anche l'immobile
     * stesso). Lista vuota se non ce ne sono o se non sono stati cercati.
     *
     * @param array<array-key, mixed> $row
     *
     * @return list<array<array-key, mixed>>
     */
    public function ownersOf(array $row): array
    {
        $immobile = is_array($row['immobile'] ?? null) ? $row['immobile'] : $row;
        $owners = $immobile['soggetti'] ?? null;
        if (!is_array($owners)) {
            return [];
        }

        return array_values(array_filter($owners, 'is_array'));
    }

    private function countError(int $id, DokicasaException $e, int $errors, int $maxErrors): void
    {
        $this->config->logger->warning('[dokicasa] errore controllando la ricerca', ['id' => $id, 'errors' => $errors, 'error' => $e->getMessage()]);
        if ($errors >= $maxErrors) {
            throw $e;
        }
    }

    /**
     * Stato del servizio per tipo; lancia ServiceUnavailableException se e' fermo.
     */
    private function assertAvailable(string $type, ?CancellationToken $cancellation): void
    {
        $health = $this->http->json('GET', '/api/scanner/health', null, ['cancellation' => $cancellation]);
        $alias = ['bulk-list-addresses' => 'list-addresses', 'mappa-sezioni' => 'mappa-catasto'];
        $key = strtoupper($alias[$type] ?? $type);
        $types = isset($health['types']) && is_array($health['types']) ? $health['types'] : [];
        $typeInfo = is_array($types[$key] ?? null) ? $types[$key] : (is_array($types[$type] ?? null) ? $types[$type] : []);
        $typeStatus = $typeInfo['status'] ?? null;
        $maintenance = isset($health['maintenance']) && is_array($health['maintenance']) ? $health['maintenance'] : [];

        if (($health['accepting_requests'] ?? null) === false || !empty($maintenance['scanner_blocked']) || $typeStatus === 'down') {
            $keyInfo = is_array($types[$key] ?? null) ? $types[$key] : [];
            $reason = $keyInfo['reason'] ?? $health['status'] ?? null;
            throw new ServiceUnavailableException(
                sprintf('Servizio non disponibile per %s: %s', $type, is_scalar($reason) ? (string) $reason : ''),
                'SERVICE_DOWN',
                503,
                $health,
                'GET',
                $this->http->url('/api/scanner/health'),
            );
        }
    }
}
