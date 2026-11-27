<?php

declare(strict_types=1);

namespace Dokicasa\Exception;

/**
 * Ricerca terminata in ERROR o CANCELLED mentre la si aspettava.
 */
class ScanFailedException extends DokicasaException
{
    /**
     * @param array<string, mixed> $request la richiesta completa (GET /api/scanner-request/{id})
     */
    public function __construct(public readonly array $request)
    {
        $id = $request['id'] ?? '?';
        $status = $request['status'] ?? 'ERROR';
        $details = $request['details'] ?? null;
        parent::__construct(
            sprintf(
                'Ricerca #%s terminata con stato %s%s',
                is_scalar($id) ? (string) $id : '?',
                is_scalar($status) ? (string) $status : 'ERROR',
                is_scalar($details) && $details !== '' ? ' (' . $details . ')' : '',
            ),
            $status === 'CANCELLED' ? 'SCAN_CANCELLED' : 'SCAN_FAILED',
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function getRequest(): array
    {
        return $this->request;
    }
}
