<?php

declare(strict_types=1);

namespace Dokicasa;

use Dokicasa\Exception\ConfigurationException;

/**
 * Ambienti ufficiali (valori pubblici di docs.dokicasa.it).
 */
enum Environment: string
{
    case Production = 'production';
    case Sandbox = 'sandbox';

    public function baseUrl(): string
    {
        return match ($this) {
            self::Production => 'https://api.dokicasa.it',
            self::Sandbox => 'https://api-dev.dokicasa.it',
        };
    }

    public static function resolve(self|string|null $value): self
    {
        if ($value instanceof self) {
            return $value;
        }

        return self::tryFrom($value ?? 'production')
            ?? throw new ConfigurationException(sprintf("Ambiente sconosciuto: %s (usa 'production' o 'sandbox')", (string) $value));
    }
}
