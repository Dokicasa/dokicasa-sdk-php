<?php

declare(strict_types=1);

namespace Dokicasa\Exception;

/**
 * Parametri di una ricerca non validi, scoperti dall'SDK PRIMA di chiamare l'API: nessuna
 * richiesta e' partita, niente e' stato addebitato.
 *
 * ```php
 * try {
 *     new VisuraCatasto(comune: 'Roma', provincia: 'RM', foglio: '12345', particella: '45', tipoVisura: TipoVisura::Analitica);
 * } catch (InvalidRequestException $e) {
 *     $e->errors();   // ['foglio' => 'Foglio: da 1 a 4 caratteri, lettere o cifre']
 * }
 * ```
 */
final class InvalidRequestException extends DokicasaException
{
    /**
     * @param array<string, string> $errors messaggio per parametro (nome dell'API, es. tipo_visura)
     */
    public function __construct(
        public readonly string $scanType,
        private readonly array $errors,
    ) {
        $list = [];
        foreach ($errors as $field => $message) {
            $list[] = "{$field}: {$message}";
        }
        parent::__construct("Parametri non validi per {$scanType}: " . implode('; ', $list), 'INVALID_REQUEST');
    }

    /** @return array<string, string> */
    public function errors(): array
    {
        return $this->errors;
    }
}
