<?php

declare(strict_types=1);

namespace Dokicasa\Exception;

/**
 * 422: dati non validi. fields() ha i messaggi per campo.
 */
class ValidationException extends ApiException
{
    /**
     * @return array<string, list<string>>
     */
    public function fields(): array
    {
        $body = is_array($this->body) ? $this->body : [];
        $map = $body['errors'] ?? $body['data'] ?? null;
        if (!is_array($map)) {
            return [];
        }
        $fields = [];
        foreach ($map as $key => $value) {
            $fields[(string) $key] = is_array($value)
                ? array_values(array_map(static fn (mixed $v): string => is_scalar($v) ? (string) $v : (string) json_encode($v), $value))
                : [is_scalar($value) ? (string) $value : (string) json_encode($value)];
        }

        return $fields;
    }

    /** Richiesta identica gia' in corso o appena fatta: non e' un errore vero. */
    public function isDuplicate(): bool
    {
        return array_key_exists('duplicate', $this->fields());
    }
}
