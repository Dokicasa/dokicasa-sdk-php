<?php

declare(strict_types=1);

namespace Dokicasa\Exception;

/**
 * Sister/Agenzia delle Entrate fermo, in manutenzione o sovraccarico (SISTER_FORCE_BLOCK, SISTER_PROBLEM, SEARCH_FAILED, 503).
 */
class ServiceUnavailableException extends ApiException
{
}
