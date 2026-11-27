<?php

declare(strict_types=1);

namespace Dokicasa;

use Dokicasa\Exception\DokicasaException;
use Psr\Http\Message\StreamInterface;

/**
 * @internal
 */
final class StreamCopier
{
    private const CHUNK = 65536;

    /**
     * @param string|resource $to
     *
     * @return array{bytes: int, path: string|null}
     */
    public static function copy(StreamInterface $from, mixed $to, ?string $filename, ?CancellationToken $cancellation = null): array
    {
        if ($from->isSeekable()) {
            $from->rewind();
        }
        if (is_resource($to)) {
            return ['bytes' => self::pump($from, $to, $cancellation), 'path' => null];
        }
        if (!is_string($to) || $to === '') {
            throw new \InvalidArgumentException('Destinazione non valida: serve un percorso o una resource scrivibile');
        }
        $path = is_dir($to) ? rtrim($to, '/\\') . DIRECTORY_SEPARATOR . ($filename ?? 'documento.pdf') : $to;
        $handle = @fopen($path, 'wb');
        if ($handle === false) {
            throw new DokicasaException(sprintf('Impossibile scrivere il file %s', $path), 'WRITE_ERROR');
        }
        try {
            $bytes = self::pump($from, $handle, $cancellation);
        } catch (\Throwable $e) {
            fclose($handle);
            @unlink($path);
            throw $e;
        }
        fclose($handle);

        return ['bytes' => $bytes, 'path' => $path];
    }

    /**
     * @param resource $handle
     */
    private static function pump(StreamInterface $from, mixed $handle, ?CancellationToken $cancellation): int
    {
        $bytes = 0;
        while (!$from->eof()) {
            $cancellation?->throwIfCancelled();
            $chunk = $from->read(self::CHUNK);
            if ($chunk === '') {
                break;
            }
            $written = fwrite($handle, $chunk);
            if ($written === false || $written !== strlen($chunk)) {
                throw new DokicasaException('Scrittura del file non riuscita', 'WRITE_ERROR');
            }
            $bytes += $written;
        }

        return $bytes;
    }
}
