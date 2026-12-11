<?php

declare(strict_types=1);

namespace Dokicasa\Scanner\Request;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\ScanType;

/**
 * Base delle richieste tipizzate. Le sottoclassi sono generate dalla specifica
 * (spec/scanner.json): dichiarano i loro parametri in definition(), qui stanno la
 * validazione, la conversione verso l'API e i parametri comuni a tutte le ricerche.
 *
 * Le richieste sono immutabili: ogni with...() restituisce una copia gia' validata.
 *
 * @phpstan-type ParamDefinition array{
 *     prop: string,
 *     type: 'string'|'integer'|'number'|'boolean'|'enum'|'list',
 *     required: bool|string,
 *     enum?: class-string<\BackedEnum>,
 *     wire?: array<string, string>,
 *     regex?: string,
 *     hint?: string,
 *     minLength?: int,
 *     maxLength?: int,
 *     min?: int|float,
 *     max?: int|float,
 *     items?: 'string'|'integer'|'number',
 *     maxItems?: int,
 * }
 * @phpstan-type CrossRule array{when: array<string, string>, forbid: array<string, list<string>>, message: string}
 */
abstract class AbstractScanRequest implements ScanRequest, \JsonSerializable
{
    private ?string $webhook = null;

    private ?string $callback = null;

    private ?bool $forceRefresh = null;

    /** @var array<string, mixed> */
    private array $extra = [];

    /** @var array<string, string> errori di conversione raccolti nel costruttore (es. enum sconosciuto) */
    private array $conversionErrors = [];

    abstract public static function scanType(): ScanType;

    /** @return array<string, ParamDefinition> parametri per nome dell'API */
    abstract protected static function definition(): array;

    /**
     * Parametri comuni (webhook, callback, force_refresh) che il tipo non accetta: con i
     * with...() restano impostabili ma non vengono inviati.
     *
     * @return list<string>
     */
    protected static function omittedCommon(): array
    {
        return [];
    }

    /** @return list<CrossRule> */
    protected static function crossRules(): array
    {
        return [];
    }

    public function type(): ScanType
    {
        return static::scanType();
    }

    /**
     * Crea la richiesta da un array con le chiavi dell'API (lo stile delle versioni 0.1 e 0.2).
     * Le chiavi che la classe non conosce passano cosi' come sono (withExtra).
     *
     * ```php
     * $req = VisuraCatasto::fromArray(['comune' => 'Roma', 'provincia' => 'RM', 'foglio' => '1', 'particella' => '2', 'tipo_visura' => 'ANALITICA']);
     * ```
     *
     * @param array<string, mixed> $params
     *
     * @throws InvalidRequestException
     */
    public static function fromArray(array $params): static
    {
        $args = [];
        $extra = [];
        $errors = [];
        $definition = static::definition();
        foreach ($params as $key => $value) {
            $key = (string) $key;
            if (isset($definition[$key])) {
                $def = $definition[$key];
                if ($value === null) {
                    continue;
                }
                $converted = self::coerce($def, $value);
                if ($converted === null) {
                    $errors[$key] = 'tipo non valido: atteso ' . match ($def['type']) {
                        'enum' => 'uno dei valori ammessi',
                        'list' => 'una lista',
                        default => $def['type'],
                    };
                    continue;
                }
                $args[$def['prop']] = $converted;
            } elseif (!in_array($key, ['webhook', 'callback', 'force_refresh'], true)) {
                $extra[$key] = $value;
            }
        }

        foreach ($definition as $name => $def) {
            if (($def['required'] === true || $def['required'] === 'sdk') && !array_key_exists($def['prop'], $args) && !isset($errors[$name])) {
                $errors[$name] = 'obbligatorio';
            }
        }
        if ($errors !== []) {
            throw new InvalidRequestException(static::scanType()->value, $errors);
        }

        /** @phpstan-ignore new.static (le sottoclassi generate sono final) */
        $request = new static(...$args);
        $request->webhook = self::stringOrNull($params['webhook'] ?? null);
        $request->callback = self::stringOrNull($params['callback'] ?? null);
        $request->forceRefresh = isset($params['force_refresh']) ? (bool) $params['force_refresh'] : null;
        $request->extra = $extra;

        return $request;
    }

    /** URL chiamato in POST a fine ricerca con { scanner_request }, firmato nell'header Signature. */
    public function withWebhook(?string $url): static
    {
        $copy = clone $this;
        $copy->webhook = $url;

        return $copy;
    }

    /** URL chiamato a fine ricerca con il risultato compatto. */
    public function withCallback(?string $url): static
    {
        $copy = clone $this;
        $copy->callback = $url;

        return $copy;
    }

    /** Rifa' sempre la ricerca, senza riusare un risultato recente. */
    public function withForceRefresh(bool $forceRefresh = true): static
    {
        $copy = clone $this;
        $copy->forceRefresh = $forceRefresh;

        return $copy;
    }

    /**
     * Parametri in piu', passati all'API cosi' come sono: per un parametro nuovo che l'SDK
     * non conosce ancora. Quelli tipizzati della classe hanno la precedenza.
     *
     * @param array<string, mixed> $params
     */
    public function withExtra(array $params): static
    {
        $copy = clone $this;
        $copy->extra = $params + $copy->extra;

        return $copy;
    }

    public function getWebhook(): ?string
    {
        return $this->webhook;
    }

    public function getCallback(): ?string
    {
        return $this->callback;
    }

    public function getForceRefresh(): ?bool
    {
        return $this->forceRefresh;
    }

    /** @return array<string, mixed> */
    public function getExtra(): array
    {
        return $this->extra;
    }

    public function toArray(): array
    {
        $out = [];
        foreach (static::definition() as $name => $def) {
            $value = $this->{$def['prop']};
            if ($value === null || $value === []) {
                continue;
            }
            if ($value instanceof \BackedEnum) {
                $value = $def['wire'][(string) $value->value] ?? $value->value;
            } elseif (is_array($value)) {
                $value = array_values($value); // sempre una lista JSON, mai un oggetto
            }
            $out[$name] = $value;
        }
        foreach (['webhook' => $this->webhook, 'callback' => $this->callback, 'force_refresh' => $this->forceRefresh] as $name => $value) {
            if ($value !== null && !in_array($name, static::omittedCommon(), true)) {
                $out[$name] = $value;
            }
        }

        return $out + $this->extra;
    }

    /** @return array<string, mixed> */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Converte un enum passato anche come stringa ('ANALITICA' o 'analitica'). Un valore
     * sconosciuto diventa un errore di validazione, non un'eccezione di PHP.
     *
     * @template T of \BackedEnum
     *
     * @param class-string<T> $class
     *
     * @return T|null
     */
    protected function toEnum(string $class, string $field, \BackedEnum|string|null $value): ?\BackedEnum
    {
        if ($value === null || $value instanceof $class) {
            return $value;
        }
        if ($value instanceof \BackedEnum) {
            $value = (string) $value->value;
        }
        $enum = $class::tryFrom($value) ?? $class::tryFrom(strtoupper($value)) ?? $class::tryFrom(strtolower($value));
        if ($enum === null) {
            $allowed = implode(', ', array_map(static fn (\BackedEnum $c): string => (string) $c->value, $class::cases()));
            $this->conversionErrors[$field] = "valore non ammesso: {$value} (ammessi: {$allowed})";
        }

        return $enum;
    }

    /**
     * Controlla i parametri. Chiamato dal costruttore e da ogni with...() delle sottoclassi.
     *
     * @throws InvalidRequestException
     */
    protected function validate(): void
    {
        $errors = $this->conversionErrors;
        $values = [];
        foreach (static::definition() as $name => $def) {
            $values[$name] = $this->{$def['prop']};
        }

        foreach (static::definition() as $name => $def) {
            if (isset($errors[$name])) {
                continue;
            }
            $value = $values[$name];
            $empty = $value === null || $value === '' || $value === [];
            $required = $def['required'];

            if ($empty) {
                if ($required === true || $required === 'sdk') {
                    $errors[$name] = 'obbligatorio';
                } elseif (is_string($required) && str_starts_with($required, 'without:')) {
                    $other = substr($required, 8);
                    if (($values[$other] ?? null) === null || $values[$other] === '') {
                        $errors[$name] = "obbligatorio se manca {$other}";
                    }
                } elseif (is_string($required) && str_starts_with($required, 'with:')) {
                    $other = substr($required, 5);
                    if (($values[$other] ?? null) !== null && $values[$other] !== '') {
                        $errors[$name] = "obbligatorio con {$other}";
                    }
                }
                continue;
            }

            if (is_array($value)) {
                $error = self::listError($def, $value);
                if ($error !== null) {
                    $errors[$name] = $error;
                }
            } else {
                $error = self::scalarError($def, $value);
                if ($error !== null) {
                    $errors[$name] = $error;
                }
            }
        }

        foreach (static::crossRules() as $rule) {
            $applies = true;
            foreach ($rule['when'] as $field => $expected) {
                $actual = $values[$field] ?? null;
                $actual = $actual instanceof \BackedEnum ? (string) $actual->value : $actual;
                $applies = $applies && $actual === $expected;
            }
            if (!$applies) {
                continue;
            }
            foreach ($rule['forbid'] as $field => $forbidden) {
                $actual = $values[$field] ?? null;
                $actual = $actual instanceof \BackedEnum ? (string) $actual->value : $actual;
                if (in_array($actual, $forbidden, true) && !isset($errors[$field])) {
                    $errors[$field] = $rule['message'];
                }
            }
        }

        if ($errors !== []) {
            throw new InvalidRequestException(static::scanType()->value, $errors);
        }
    }

    /**
     * Errore di un valore singolo (stringa o numero), o null se va bene.
     *
     * @param ParamDefinition $def
     */
    private static function scalarError(array $def, mixed $value): ?string
    {
        if (is_string($value)) {
            $length = mb_strlen($value);
            if (isset($def['regex']) && preg_match('~' . str_replace('~', '\~', $def['regex']) . '~u', $value) !== 1) {
                return $def['hint'] ?? 'formato non valido';
            }
            if (isset($def['maxLength']) && $length > $def['maxLength']) {
                return "al massimo {$def['maxLength']} caratteri";
            }
            if (isset($def['minLength']) && $length < $def['minLength']) {
                return "almeno {$def['minLength']} caratteri";
            }

            return null;
        }
        if (is_int($value) || is_float($value)) {
            if (is_float($value) && !is_finite($value)) {
                return 'numero non valido';
            }
            $min = $def['min'] ?? null;
            $max = $def['max'] ?? null;
            if (($min !== null && $value < $min) || ($max !== null && $value > $max)) {
                return match (true) {
                    $min !== null && $max !== null => 'da ' . self::number($min) . ' a ' . self::number($max),
                    $min !== null => 'almeno ' . self::number($min),
                    default => 'al massimo ' . self::number((float) $max),
                };
            }
        }

        return null;
    }

    /**
     * Errore di una lista: numero di elementi, poi ogni elemento con le regole del parametro
     * (pattern, lunghezza, minimo e massimo valgono per il singolo elemento).
     *
     * @param ParamDefinition $def
     * @param array<array-key, mixed> $value
     */
    private static function listError(array $def, array $value): ?string
    {
        if (isset($def['maxItems']) && count($value) > $def['maxItems']) {
            return "al massimo {$def['maxItems']} elementi";
        }
        $items = $def['items'] ?? 'string';
        foreach (array_values($value) as $i => $item) {
            $ok = match ($items) {
                'integer' => is_int($item),
                'number' => is_int($item) || is_float($item),
                default => is_string($item),
            };
            $position = $i + 1;
            if (!$ok) {
                return "elemento {$position}: atteso " . ($items === 'integer' ? 'intero' : ($items === 'number' ? 'numero' : 'stringa'));
            }
            $error = self::scalarError($def, $item);
            if ($error !== null) {
                return "elemento {$position} (" . (is_string($item) ? "'{$item}'" : (is_int($item) || is_float($item) ? self::number($item) : '?')) . "): {$error}";
            }
        }

        return null;
    }

    /** Numero per i messaggi, all'italiana: 0.5 -> "0,5". */
    private static function number(int|float $value): string
    {
        return str_replace('.', ',', (string) $value);
    }

    /**
     * Porta un valore arrivato da un array al tipo del parametro: 123 -> '123' per le
     * stringhe, '5' -> 5 per gli interi, '0,5' / '0.5' -> 0.5 per i numeri, '1'/'true' -> true
     * per i booleani, ogni elemento per le liste. null se il valore non si puo' convertire.
     *
     * @param ParamDefinition $def
     *
     * @return string|int|float|bool|\BackedEnum|list<mixed>|null
     */
    private static function coerce(array $def, mixed $value): string|int|float|bool|\BackedEnum|array|null
    {
        return match ($def['type']) {
            'string' => is_string($value) ? $value : (is_int($value) || is_float($value) ? (string) $value : null),
            'integer' => is_int($value) ? $value : (is_string($value) && ctype_digit($value) ? (int) $value : null),
            'number' => is_int($value) || is_float($value) ? (float) $value : (is_string($value) && is_numeric(str_replace(',', '.', trim($value))) ? (float) str_replace(',', '.', trim($value)) : null),
            'list' => is_array($value) ? self::coerceList($def['items'] ?? 'string', $value) : null,
            'boolean' => is_bool($value) ? $value : (in_array($value, [0, 1, '0', '1', 'true', 'false'], true) ? in_array($value, [1, '1', 'true'], true) : null),
            'enum' => $value instanceof \BackedEnum ? $value : (is_string($value) ? (isset($def['wire']) ? ((string) array_search($value, $def['wire'], true) ?: $value) : $value) : null),
        };
    }

    /**
     * @param array<array-key, mixed> $value
     *
     * @return list<mixed>
     */
    private static function coerceList(string $items, array $value): array
    {
        $out = [];
        foreach ($value as $item) {
            $converted = self::coerce(['prop' => '', 'type' => $items === 'number' ? 'number' : ($items === 'integer' ? 'integer' : 'string'), 'required' => false], $item);
            // un elemento non convertibile resta com'e': lo segnala validate() con la posizione
            $out[] = $converted ?? $item;
        }

        return $out;
    }

    private static function stringOrNull(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
