<?php

declare(strict_types=1);

namespace Dokicasa\Support;

/**
 * Funzioni di servizio (query string Laravel, Retry-After, backoff, nome del file).
 *
 * @internal
 */
final class Utils
{
    /**
     * Attesa esponenziale con jitter (full jitter), limitata a $maxMs.
     *
     * @param (callable(): float)|null $random numero casuale in [0, 1)
     */
    public static function backoffDelay(int $attempt, int $baseMs, int $maxMs, ?callable $random = null): int
    {
        $random ??= static fn (): float => mt_rand() / (mt_getrandmax() + 1);
        $exp = min($maxMs, $baseMs * (2 ** min($attempt, 30)));

        return (int) round($exp / 2 + $random() * ($exp / 2));
    }

    /**
     * Retry-After in secondi (numero o data HTTP), oppure null.
     */
    public static function parseRetryAfter(?string $value, ?int $nowMs = null): ?int
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        $value = trim($value);
        if (is_numeric($value)) {
            return (int) ceil(max(0.0, (float) $value));
        }
        $date = \DateTimeImmutable::createFromFormat(\DATE_RFC7231, $value)
            ?: \DateTimeImmutable::createFromFormat(\DATE_RFC850, $value);
        if ($date === false) {
            $timestamp = strtotime($value);
            if ($timestamp === false) {
                return null;
            }
            $date = (new \DateTimeImmutable())->setTimestamp($timestamp);
        }
        $nowMs ??= (int) floor(microtime(true) * 1000);

        return (int) max(0, ceil(($date->getTimestamp() * 1000 - $nowMs) / 1000));
    }

    /**
     * Query string nello stile di Laravel: liste come `a[]=1&a[]=2`, array associativi come
     * `filters[foglio][]=12`, booleani come 1/0. I null si saltano.
     *
     * @param array<array-key, mixed>|null $params
     */
    public static function buildQuery(?array $params): string
    {
        if ($params === null || $params === []) {
            return '';
        }
        $parts = [];
        $add = static function (string $key, mixed $value) use (&$add, &$parts): void {
            if ($value === null) {
                return;
            }
            if ($value instanceof \BackedEnum) {
                $value = $value->value;
            }
            if (is_array($value)) {
                $isList = array_is_list($value);
                foreach ($value as $k => $v) {
                    $add($isList ? $key . '[]' : $key . '[' . $k . ']', $v);
                }

                return;
            }
            if (is_bool($value)) {
                $value = $value ? '1' : '0';
            } elseif (is_scalar($value) || $value instanceof \Stringable) {
                $value = (string) $value;
            } else {
                return;
            }
            $parts[] = rawurlencode($key) . '=' . rawurlencode($value);
        };
        foreach ($params as $k => $v) {
            $add((string) $k, $v);
        }

        return $parts === [] ? '' : '?' . implode('&', $parts);
    }

    /**
     * Nome del file da Content-Disposition (filename* RFC 5987 o filename).
     */
    public static function filenameFromContentDisposition(?string $header): ?string
    {
        if ($header === null || $header === '') {
            return null;
        }
        if (preg_match("/filename\\*\\s*=\\s*(?:UTF-8|utf-8)''([^;]+)/", $header, $m) === 1) {
            $raw = trim(trim($m[1]), '"');
            // decodeURIComponent lancia sulle sequenze rotte: qui si scarta e si prova con filename=
            if (preg_match('/%(?![0-9A-Fa-f]{2})/', $raw) !== 1) {
                $decoded = rawurldecode($raw);
                if (mb_check_encoding($decoded, 'UTF-8')) {
                    return self::safeFilename($decoded);
                }
            }
        }
        if (preg_match('/filename\s*=\s*("([^"]*)"|[^;]+)/i', $header, $m) === 1) {
            $value = isset($m[2]) && $m[2] !== '' ? $m[2] : $m[1];
            $value = trim(trim($value), '"');

            return $value === '' ? null : self::safeFilename($value);
        }

        return null;
    }

    /** Niente percorsi nel nome che arriva dal server (../../etc/passwd). */
    private static function safeFilename(string $name): ?string
    {
        $name = basename(str_replace('\\', '/', $name));

        return $name === '' || $name === '.' || $name === '..' ? null : $name;
    }
}
