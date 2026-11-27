<?php

declare(strict_types=1);

namespace Dokicasa;

/**
 * Utente per conto del quale chiama un partner SSO (header X-Dokicasa-User):
 * - stringa gia' pronta: 'wikicasa:98765' o 'email:mario@agenzia.it';
 * - ['source' => 'wikicasa', 'id' => 98765] -> 'wikicasa:98765';
 * - ['email' => 'mario@agenzia.it'] -> 'email:mario@agenzia.it'.
 */
final class ActingUser
{
    public const DEFAULT_HEADER = 'X-Dokicasa-User';

    /**
     * @param string|array<string, string|int> $user ['source' => ..., 'id' => ...] o ['email' => ...]
     */
    public static function format(string|array $user): string
    {
        if (is_string($user)) {
            return $user;
        }
        if (isset($user['email'])) {
            return 'email:' . $user['email'];
        }
        if (isset($user['source'], $user['id'])) {
            return $user['source'] . ':' . $user['id'];
        }

        throw new \InvalidArgumentException("Utente non valido: serve una stringa, ['source' => ..., 'id' => ...] o ['email' => ...]");
    }
}
