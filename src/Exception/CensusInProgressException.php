<?php

declare(strict_types=1);

namespace Dokicasa\Exception;

/**
 * 400 PENDING_CENSIMENTO: c'e' gia' un censimento in corso per l'utente.
 */
class CensusInProgressException extends ApiException
{
}
