<?php

declare(strict_types=1);

namespace Dokicasa;

/**
 * Stati di una richiesta scanner. ENQUEUED/WAITING/SCANNING/PENDING_CALLBACK sono transitori.
 */
enum ScannerRequestStatus: string
{
    case Enqueued = 'ENQUEUED';
    case Waiting = 'WAITING';
    case Scanning = 'SCANNING';
    case PendingCallback = 'PENDING_CALLBACK';
    case Success = 'SUCCESS';
    case Error = 'ERROR';
    case Cancelled = 'CANCELLED';

    public const FINAL_STATUSES = ['SUCCESS', 'ERROR', 'CANCELLED'];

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
