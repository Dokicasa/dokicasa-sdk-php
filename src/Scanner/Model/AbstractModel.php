<?php

declare(strict_types=1);

namespace Dokicasa\Scanner\Model;

/**
 * Base dei modelli delle risposte. Un modello tiene il JSON dell'API cosi' com'e' e i
 * getter lo leggono convertendo i tipi: un campo nuovo dell'API non rompe niente e resta
 * leggibile con get('campo') o raw().
 *
 * I getter non lanciano eccezioni su dati inattesi: restituiscono null (stringa vuota,
 * numero scritto male, data non valida).
 */
abstract class AbstractModel implements \JsonSerializable
{
    /** @param array<array-key, mixed> $raw */
    final public function __construct(private readonly array $raw)
    {
    }

    /** @param array<array-key, mixed> $data */
    public static function fromArray(array $data): static
    {
        return new static($data);
    }

    /**
     * @param iterable<mixed> $rows
     *
     * @return list<static>
     */
    public static function listOf(iterable $rows): array
    {
        $out = [];
        foreach ($rows as $row) {
            if (is_array($row)) {
                $out[] = new static($row);
            }
        }

        return $out;
    }

    /**
     * Il JSON dell'API, intero.
     *
     * @return array<array-key, mixed>
     */
    public function raw(): array
    {
        return $this->raw;
    }

    /** @return array<array-key, mixed> */
    public function toArray(): array
    {
        return $this->raw;
    }

    /** @return array<array-key, mixed> */
    public function jsonSerialize(): array
    {
        return $this->raw;
    }

    /** Un campo qualsiasi, anche annidato con il punto (es. 'immobile.score'). */
    public function get(string $path, mixed $default = null): mixed
    {
        return self::dig($this->raw, $path) ?? $default;
    }

    /** @param list<string> $paths il primo presente vince */
    protected function first(array $paths): mixed
    {
        foreach ($paths as $path) {
            $value = self::dig($this->raw, $path);
            if ($value !== null) {
                return $value;
            }
        }

        return null;
    }

    /** @param list<string> $paths */
    protected function str(array $paths): ?string
    {
        $value = $this->first($paths);
        if (is_string($value)) {
            $value = trim($value);

            return $value === '' ? null : $value;
        }

        return is_int($value) || is_float($value) ? (string) $value : null;
    }

    /**
     * Stringa cosi' come arriva, senza togliere gli spazi: per i valori da rimandare
     * identici all'API (es. value di una riga da scegliere).
     *
     * @param list<string> $paths
     */
    protected function exactStr(array $paths): ?string
    {
        $value = $this->first($paths);

        return is_string($value) && $value !== '' ? $value : null;
    }

    /** @param list<string> $paths */
    protected function int(array $paths): ?int
    {
        $value = $this->first($paths);
        if (is_int($value)) {
            return $value;
        }

        return (is_string($value) || is_float($value)) && is_numeric($value) ? (int) $value : null;
    }

    /**
     * Numero anche scritto all'italiana: "1.239,50" -> 1239.5.
     *
     * @param list<string> $paths
     */
    protected function decimal(array $paths): ?float
    {
        $value = $this->first($paths);
        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }
        if (!is_string($value) || trim($value) === '') {
            return null;
        }
        $value = str_replace([' ', '€'], '', trim($value));
        if (str_contains($value, ',')) {
            $value = str_replace(['.', ','], ['', '.'], $value);
        }

        return is_numeric($value) ? (float) $value : null;
    }

    /** @param list<string> $paths */
    protected function bool(array $paths): ?bool
    {
        $value = $this->first($paths);
        if (is_bool($value)) {
            return $value;
        }
        if (is_int($value) || (is_string($value) && in_array($value, ['0', '1'], true))) {
            return (bool) (int) $value;
        }
        if (is_string($value) && in_array(strtolower($value), ['true', 'false'], true)) {
            return strtolower($value) === 'true';
        }

        return null;
    }

    /** @param list<string> $paths */
    protected function dateTime(array $paths): ?\DateTimeImmutable
    {
        $value = $this->str($paths);
        if ($value === null) {
            return null;
        }
        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception) {
            return null;
        }
    }

    /**
     * @template T of \BackedEnum
     *
     * @param list<string> $paths
     * @param class-string<T> $class
     *
     * @return T|null
     */
    protected function enum(array $paths, string $class): ?\BackedEnum
    {
        $value = $this->str($paths);

        return $value === null ? null : $class::tryFrom($value);
    }

    /**
     * @template T of AbstractModel
     *
     * @param list<string> $paths
     * @param class-string<T> $class
     *
     * @return T|null
     */
    protected function model(array $paths, string $class): ?AbstractModel
    {
        $value = $this->first($paths);

        return is_array($value) ? $class::fromArray($value) : null;
    }

    /**
     * @template T of AbstractModel
     *
     * @param list<string> $paths
     * @param class-string<T> $class
     *
     * @return list<T>
     */
    protected function listOfModels(array $paths, string $class): array
    {
        $value = $this->first($paths);

        return is_array($value) ? $class::listOf($value) : [];
    }

    /**
     * Mappa chiave -> modello (es. subalterno -> unita'). Una mappa vuota puo' arrivare come
     * lista vuota ([] invece di {}): in tutti e due i casi si ottiene [].
     *
     * @template T of AbstractModel
     *
     * @param list<string> $paths
     * @param class-string<T> $class
     *
     * @return array<array-key, T>
     */
    protected function mapOfModels(array $paths, string $class): array
    {
        $value = $this->first($paths);
        if (!is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $key => $item) {
            if (is_array($item)) {
                $out[$key] = $class::fromArray($item);
            }
        }

        return $out;
    }

    /**
     * Lista di stringhe: i numeri diventano stringhe, il resto si scarta.
     *
     * @param list<string> $paths
     *
     * @return list<string>
     */
    protected function stringList(array $paths): array
    {
        $value = $this->first($paths);
        if (!is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $item) {
            if (is_string($item) || is_int($item) || is_float($item)) {
                $out[] = (string) $item;
            }
        }

        return $out;
    }

    /**
     * Lista di interi: le stringhe numeriche diventano interi, il resto si scarta.
     *
     * @param list<string> $paths
     *
     * @return list<int>
     */
    protected function intList(array $paths): array
    {
        $value = $this->first($paths);
        if (!is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $item) {
            if (is_int($item)) {
                $out[] = $item;
            } elseif (is_string($item) && preg_match('/^-?\d+$/', $item) === 1) {
                $out[] = (int) $item;
            }
        }

        return $out;
    }

    /**
     * @param list<string> $paths
     *
     * @return array<string, string>
     */
    protected function stringMap(array $paths): array
    {
        $value = $this->first($paths);
        if (!is_array($value)) {
            return [];
        }
        $out = [];
        foreach ($value as $key => $item) {
            if (is_scalar($item)) {
                $out[(string) $key] = (string) $item;
            }
        }

        return $out;
    }

    /** @param array<array-key, mixed> $data */
    private static function dig(array $data, string $path): mixed
    {
        if (array_key_exists($path, $data)) {
            return $data[$path];
        }
        $current = $data;
        foreach (explode('.', $path) as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return null;
            }
            $current = $current[$segment];
        }

        return $current;
    }
}
