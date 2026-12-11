<?php

declare(strict_types=1);

namespace Dokicasa;

/**
 * Tipi di ricerca (POST /api/scanner/{type}). I metodi accettano anche la stringa.
 */
enum ScanType: string
{
    case Catasto = 'catasto';
    case ElencoImmobili = 'elenco-immobili';
    case IntestatariCatasto = 'intestatari-catasto';
    case VisuraCatasto = 'visura-catasto';
    case VisuraTaxData = 'visura-tax-data';
    case TaxData = 'tax-data';
    case IspezioneCatasto = 'ispezione-catasto';
    case IspezioneTaxData = 'ispezione-tax-data';
    case NotaCatasto = 'nota-catasto';
    case NotaTaxData = 'nota-tax-data';
    case MappaCatasto = 'mappa-catasto';
    case MappaSezioni = 'mappa-sezioni';
    case ElaboratoPlanimetrico = 'elaborato-planimetrico';
    case SearchFiscalCode = 'search-fiscal-code';
    case SearchCompany = 'search-company';
    case ImmobiliByName = 'immobili-by-name';
    case ListAddresses = 'list-addresses';
    case BulkListAddresses = 'bulk-list-addresses';
    case AttoCompravenduto = 'atto-compravenduto';
}
