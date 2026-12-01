<?php

declare(strict_types=1);

namespace Dokicasa;

/**
 * Stati della ricerca dei proprietari (`owners_lookup`) chiesta con `with_owners`.
 * PENDING e RUNNING sono transitori; DONE, TOO_MANY_UNITS, INSUFFICIENT_FUNDS e NO_UNITS finali.
 */
enum OwnersLookupStatus: string
{
    case Pending = 'PENDING';
    case Running = 'RUNNING';
    case Done = 'DONE';
    case TooManyUnits = 'TOO_MANY_UNITS';
    case InsufficientFunds = 'INSUFFICIENT_FUNDS';
    case NoUnits = 'NO_UNITS';

    public const FINAL_STATUSES = ['DONE', 'TOO_MANY_UNITS', 'INSUFFICIENT_FUNDS', 'NO_UNITS'];

    public function isFinal(): bool
    {
        return in_array($this->value, self::FINAL_STATUSES, true);
    }

    public static function isFinalStatus(mixed $status): bool
    {
        if ($status instanceof self) {
            return $status->isFinal();
        }

        return is_string($status) && in_array($status, self::FINAL_STATUSES, true);
    }
}
