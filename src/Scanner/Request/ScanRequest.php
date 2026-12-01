<?php

declare(strict_types=1);

namespace Dokicasa\Scanner\Request;

use Dokicasa\ScanType;

/**
 * Una ricerca del Market Scanner pronta da lanciare: tipo e parametri gia' validati.
 *
 * Le classi concrete (VisuraCatasto, ListAddresses, TaxData, ...) si passano a
 * `$dk->scanner->run()` / `create()`. Chi ha bisogno di un tipo non ancora coperto puo'
 * implementare questa interfaccia da se'.
 */
interface ScanRequest
{
    /** Il tipo di ricerca (POST /api/scanner/{type}). */
    public function type(): ScanType;

    /**
     * I parametri come li vuole l'API (chiavi snake_case, valori gia' convertiti).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array;
}
