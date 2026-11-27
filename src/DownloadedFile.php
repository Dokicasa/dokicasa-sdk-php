<?php

declare(strict_types=1);

namespace Dokicasa;

use Psr\Http\Message\StreamInterface;

/**
 * File scaricato (PDF, XLSX...).
 *
 * - Scaricato su file o resource: $path / $bytes dicono dove e quanto, $body e' null.
 * - Senza destinazione: $body e' lo stream PSR-7 della risposta, da leggere o salvare con saveTo().
 */
final class DownloadedFile
{
    public function __construct(
        public readonly ?string $contentType,
        public readonly ?string $filename,
        public readonly ?StreamInterface $body = null,
        public readonly ?string $path = null,
        public readonly ?int $bytes = null,
    ) {
    }

    /** Tutto il contenuto in memoria (solo per file piccoli; meglio saveTo). */
    public function contents(): string
    {
        if ($this->body === null) {
            if ($this->path !== null && is_file($this->path)) {
                return (string) file_get_contents($this->path);
            }
            throw new \LogicException('Il file e\' gia\' stato scritto su una resource: il contenuto non e\' piu\' qui');
        }
        if ($this->body->isSeekable()) {
            $this->body->rewind();
        }

        return $this->body->getContents();
    }

    /**
     * Copia lo stream su un file o una resource, a blocchi. Restituisce i byte scritti.
     *
     * @param string|resource $to percorso (file o cartella esistente: si usa $filename) o resource scrivibile
     */
    public function saveTo(mixed $to): int
    {
        if ($this->body === null) {
            throw new \LogicException('Il file e\' gia\' stato salvato' . ($this->path !== null ? ' in ' . $this->path : ''));
        }

        return StreamCopier::copy($this->body, $to, $this->filename)['bytes'];
    }
}
