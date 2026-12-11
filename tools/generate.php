<?php

declare(strict_types=1);

/**
 * Genera dalla specifica (spec/scanner.json, copia di sdk/spec/scanner.resolved.json di
 * dokicasa-api) le classi tipizzate del Market Scanner:
 *
 *   src/Scanner/Enum/*.php      valori ammessi (TipoVisura, CatastoType, ...)
 *   src/Scanner/Request/*.php   una classe per tipo di ricerca (VisuraCatasto, ...)
 *   src/Scanner/Model/*.php     modelli delle risposte (ScannerRequest, Unit, ...)
 *   docs/ricerche.md            riferimento di tutti i tipi con i parametri
 *
 * Uso: composer generate          (scrive)
 *      composer generate -- --check (fallisce se i file non sono aggiornati: usato dai test)
 *
 * La logica (validazione, conversioni, metodi comodi) sta nelle classi scritte a mano
 * (AbstractScanRequest, AbstractModel, i trait in src/Scanner/Model/Concerns): qui solo la
 * forma, cosi' i file generati restano semplici da leggere.
 */

$root = dirname(__DIR__);
$check = in_array('--check', $argv, true);
$spec = json_decode((string) file_get_contents("{$root}/spec/scanner.json"), true, 512, JSON_THROW_ON_ERROR);

const HEADER = "<?php\n\ndeclare(strict_types=1);\n\n// GENERATO da spec/scanner.json con `composer generate`: non modificare a mano.\n\n";

/** Enum gia' esistenti nell'SDK (API pubblica dalla 0.1): si riusano invece di generarli. */
$existingEnums = [
    'ScanStatus' => 'Dokicasa\\ScannerRequestStatus',
    'OwnersLookupStatus' => 'Dokicasa\\OwnersLookupStatus',
];
/** Modelli con comportamento scritto a mano, in src/Scanner/Model/Concerns. */
$modelTraits = [
    'ScannerRequest' => 'Concerns\\ScannerRequestResults',
    'Unit' => 'Concerns\\UnitHelpers',
    'AttoCompravendutoResult' => 'Concerns\\AttoCompravendutoHelpers',
    'OwnersLookup' => null,
];
/** Valori di esempio per gli esempi nei commenti e in docs/ricerche.md. */
$examples = [
    'comune' => "'Roma'", 'provincia' => "'RM'", 'foglio' => "'123'", 'particella' => "'45'", 'subalterno' => "'7'",
    'tax_code' => "'RSSMRA80A01H501U'", 'tax_data' => "'RSSMRA80A01H501U'", 'first_name' => "'Mario'", 'last_name' => "'Rossi'",
    'company_name' => "'Dokidoc'", 'indirizzo' => "'Via del Corso'", 'numero_registro_particolare' => "'1234'", 'anno_registro' => "'2020'",
    'month' => '7', 'year' => '2026',
];

function camel(string $name): string
{
    return lcfirst(str_replace(' ', '', ucwords(str_replace(['_', '-'], ' ', strtolower($name)))));
}

function pascal(string $name): string
{
    $name = preg_replace('/[^A-Za-z0-9]+/', ' ', iconv('UTF-8', 'ASCII//TRANSLIT', $name) ?: $name) ?? $name;

    return str_replace(' ', '', ucwords(strtolower(trim($name))));
}

function enumCase(string $value, string $label): string
{
    return strlen($value) === 1 ? pascal($label) : pascal($value);
}

function export(mixed $value): string
{
    if (is_array($value)) {
        $isList = array_is_list($value);
        $parts = [];
        foreach ($value as $k => $v) {
            $parts[] = ($isList ? '' : var_export($k, true) . ' => ') . export($v);
        }

        return '[' . implode(', ', $parts) . ']';
    }

    return var_export($value, true);
}

function phpdocEscape(string $text): string
{
    return str_replace('*/', '* /', $text);
}

$files = [];

// ---------------------------------------------------------------- enum
$enumClass = [];
foreach ($spec['enums'] as $name => $enum) {
    if (isset($existingEnums[$name])) {
        $enumClass[$name] = '\\' . $existingEnums[$name];
        continue;
    }
    $enumClass[$name] = '\\Dokicasa\\Scanner\\Enum\\' . $name;
    $cases = '';
    $labels = '';
    foreach ($enum['values'] as $value => $label) {
        $case = enumCase((string) $value, $label);
        $cases .= "    /** " . phpdocEscape($label) . " */\n    case {$case} = " . var_export((string) $value, true) . ";\n";
        $labels .= "            self::{$case} => " . var_export($label, true) . ",\n";
    }
    $finalMethod = '';
    if (!empty($enum['final'])) {
        $finalCases = implode(', ', array_map(static fn (string $v): string => 'self::' . enumCase($v, (string) $enum['values'][$v]), $enum['final']));
        $finalMethod = "\n    /** Stato finale: non cambia piu'. */\n    public function isFinal(): bool\n    {\n        return in_array(\$this, [{$finalCases}], true);\n    }\n";
    }
    $files["src/Scanner/Enum/{$name}.php"] = HEADER . <<<PHP
namespace Dokicasa\\Scanner\\Enum;

/**
 * {$enum['description']}.
 */
enum {$name}: string
{
{$cases}
    /** Etichetta leggibile, in italiano. */
    public function label(): string
    {
        return match (\$this) {
{$labels}        };
    }
{$finalMethod}}

PHP;
}

// ---------------------------------------------------------------- richieste
$docRows = [];
foreach ($spec['types'] as $slug => $type) {
    $class = $type['class'];
    $required = [];
    $optional = [];
    foreach ($type['params'] as $param) {
        if (!empty($param['common'])) {
            continue; // webhook, callback, force_refresh: in AbstractScanRequest
        }
        ($param['required'] === true || $param['required'] === 'sdk') ? $required[] = $param : $optional[] = $param;
    }
    $params = array_merge($required, $optional);

    $uses = [];
    $ctorArgs = [];
    $assign = [];
    $props = [];
    $getters = [];
    $withs = [];
    $definition = [];
    $docParams = [];
    $exampleArgs = [];
    foreach ($params as $param) {
        $name = $param['name'];
        $prop = camel($name);
        $isRequired = $param['required'] === true || $param['required'] === 'sdk';
        $desc = phpdocEscape($param['description'] ?? $name);
        $def = ['prop' => $prop, 'type' => $param['type'], 'required' => $param['required']];

        if ($param['type'] === 'enum') {
            $enum = $param['enum'];
            $short = $enum;
            $uses[] = "use Dokicasa\\Scanner\\Enum\\{$enum};";
            $propType = "?{$short}";
            $argType = $isRequired ? "{$short}|string" : "{$short}|string|null";
            $assign[] = "        \$this->{$prop} = \$this->toEnum({$short}::class, '{$name}', \${$prop});";
            $getterType = "?{$short}";
            $withType = "{$short}|string|null";
            $withAssign = "\$copy->{$prop} = \$copy->toEnum({$short}::class, '{$name}', \${$prop});";
            $def['enum'] = "{$short}::class";
            if (!empty($param['wire'])) {
                $def['wire'] = $param['wire'];
            }
            $firstCase = enumCase((string) array_key_first($spec['enums'][$enum]['values']), (string) reset($spec['enums'][$enum]['values']));
            $example = "{$short}::{$firstCase}";
        } elseif ($param['type'] === 'list') {
            $itemType = ['string' => 'string', 'integer' => 'int', 'number' => 'float'][$param['items'] ?? 'string'];
            $propType = '?array';
            $argType = $isRequired ? 'array' : '?array';
            $assign[] = "        \$this->{$prop} = \${$prop};";
            $getterType = '?array';
            $withType = '?array';
            $withAssign = "\$copy->{$prop} = \${$prop};";
            $def['items'] = $param['items'] ?? 'string';
            $listDoc = "list<{$itemType}>";
            $example = $itemType === 'string' ? "['1', '2']" : '[1, 2]';
        } else {
            $scalar = ['string' => 'string', 'integer' => 'int', 'number' => 'float', 'boolean' => 'bool'][$param['type']];
            $propType = "?{$scalar}";
            $argType = $isRequired ? $scalar : "?{$scalar}";
            $assign[] = "        \$this->{$prop} = \${$prop};";
            $getterType = "?{$scalar}";
            $withType = "?{$scalar}";
            $withAssign = "\$copy->{$prop} = \${$prop};";
            $example = $examples[$name] ?? ($scalar === 'string' ? "'...'" : ($scalar === 'int' ? '10' : ($scalar === 'float' ? '1.5' : 'true')));
        }
        foreach (['regex', 'minLength', 'maxLength', 'min', 'max', 'maxItems'] as $key) {
            if (isset($param[$key])) {
                $def[$key] = $param[$key];
            }
        }
        if (isset($param['pattern'])) {
            $def['hint'] = $spec['patterns'][$param['pattern']]['description'];
        }

        $ctorArgs[] = "        {$argType} \${$prop}" . ($isRequired ? '' : ' = null') . ',';
        $props[] = "    protected {$propType} \${$prop} = null;";
        $isList = $param['type'] === 'list';
        if ($isList) {
            $props[array_key_last($props)] = "    /** @var {$listDoc}|null */\n" . $props[array_key_last($props)];
        }
        $docParams[] = "     * @param " . ($isList ? ($isRequired ? $listDoc : "{$listDoc}|null") : $argType) . " \${$prop} {$desc}";
        $getterName = 'get' . ucfirst($prop);
        $getterDoc = $isList ? "    /**\n     * {$desc}\n     *\n     * @return {$listDoc}|null\n     */" : "    /** {$desc} */";
        $getters[] = "{$getterDoc}\n    public function {$getterName}(): {$getterType}\n    {\n        return \$this->{$prop};\n    }";
        $withParamDoc = $isList ? "\n     * @param {$listDoc}|null \${$prop}\n     *" : '';
        $withs[] = "    /**\n     * {$desc}\n     *{$withParamDoc}\n     * @throws InvalidRequestException\n     */\n    public function " . (preg_match('/^with[A-Z]/', $prop) ? $prop : 'with' . ucfirst($prop)) . "({$withType} \${$prop}): static\n    {\n        \$copy = clone \$this;\n        {$withAssign}\n        \$copy->validate();\n\n        return \$copy;\n    }";
        $exported = export($def);
        if (isset($def['enum'])) {
            $exported = str_replace("'{$def['enum']}'", $def['enum'], $exported); // TipoVisura::class senza apici
        }
        $definition[] = '            ' . var_export($name, true) . " => {$exported},";
        if ($isRequired) {
            $exampleArgs[] = "{$prop}: {$example}";
        }
        $docRows[$slug][] = [
            'name' => $name, 'php' => $prop, 'type' => match ($param['type']) {
                'enum' => $param['enum'], 'integer' => 'int', 'boolean' => 'bool', 'number' => 'float',
                'list' => 'list<' . ($param['items'] ?? 'string') . '>' . (isset($param['maxItems']) ? ", max {$param['maxItems']}" : ''),
                default => $param['type'],
            },
            'required' => $param['required'], 'desc' => $param['description'] ?? '',
        ];
    }

    $omitted = '';
    if (!empty($type['omit_common'])) {
        $omitted = "\n    protected static function omittedCommon(): array\n    {\n        return " . export(array_values($type['omit_common'])) . ";\n    }\n";
    }
    $crossRules = '';
    if (!empty($type['rules'])) {
        $crossRules = "\n    protected static function crossRules(): array\n    {\n        return " . export($type['rules']) . ";\n    }\n";
    }
    $uses = array_unique(array_merge(['use Dokicasa\\Exception\\InvalidRequestException;', 'use Dokicasa\\ScanType;'], $uses));
    usort($uses, static fn (string $a, string $b): int => strcasecmp(rtrim($a, ';'), rtrim($b, ';')));
    $usesBlock = implode("\n", $uses);
    $scanCase = pascal($slug);
    $exampleCall = "new {$class}(" . implode(', ', $exampleArgs) . ')';
    $stepParams = array_values(array_filter(['selected_value', 'address_value', 'elaborato_planimetrico'], static fn (string $p): bool => in_array($p, array_column($params, 'name'), true)));
    $stepWith = implode(' / ', array_map(static fn (string $p): string => 'with' . ucfirst(camel($p)) . '()', $stepParams));
    $multi = $stepParams !== [] ? "\n *\n * Ricerca in piu' passi: il primo risultato propone delle scelte; si rilancia la stessa\n * richiesta con {$stepWith} e il valore scelto." : '';
    $files["src/Scanner/Request/{$class}.php"] = HEADER . "namespace Dokicasa\\Scanner\\Request;\n\n{$usesBlock}\n\n" . <<<PHP
/**
 * {$type['summary']}.
 *
 * POST /api/scanner/{$slug}{$multi}
 *
 * ```php
 * \$result = \$dk->scanner->run({$exampleCall});
 * ```
 */
final class {$class} extends AbstractScanRequest
{
PHP . "\n" . implode("\n\n", $props) . "\n\n    /**\n" . implode("\n", $docParams) . "\n     *\n     * @throws InvalidRequestException\n     */\n    public function __construct(\n" . implode("\n", $ctorArgs) . "\n    ) {\n" . implode("\n", $assign) . "\n        \$this->validate();\n    }\n\n    public static function scanType(): ScanType\n    {\n        return ScanType::{$scanCase};\n    }\n\n    protected static function definition(): array\n    {\n        return [\n" . implode("\n", $definition) . "\n        ];\n    }\n{$omitted}{$crossRules}\n" . implode("\n\n", $getters) . "\n\n" . implode("\n\n", $withs) . "\n}\n";
}

// ---------------------------------------------------------------- modelli
foreach ($spec['models'] as $name => $model) {
    if (array_key_exists($name, $modelTraits) && $modelTraits[$name] === null) {
        continue; // OwnersLookup: classe esistente Dokicasa\OwnersLookup
    }
    $methods = [];
    $uses = [];
    foreach ($model['fields'] as $field => $def) {
        $getter = 'get' . ucfirst(camel($def['sdk_name'] ?? $field));
        $paths = export($def['source'] ?? [$field]);
        $desc = phpdocEscape($def['description'] ?? str_replace('_', ' ', $field));
        [$returnType, $body, $doc] = match ($def['type']) {
            'string' => ['?string', '$this->' . (empty($def['exact']) ? 'str' : 'exactStr') . "({$paths})", null],
            'integer' => [isset($def['default']) ? 'int' : '?int', "\$this->int({$paths})" . (isset($def['default']) ? ' ?? ' . var_export($def['default'], true) : ''), null],
            'number', 'decimal' => ['?float', "\$this->decimal({$paths})", null],
            'boolean' => [isset($def['default']) ? 'bool' : '?bool', "\$this->bool({$paths})" . (isset($def['default']) ? ' ?? ' . var_export($def['default'], true) : ''), null],
            'datetime' => ['?\\DateTimeImmutable', "\$this->dateTime({$paths})", null],
            'enum' => ['?' . $enumClass[$def['enum']], "\$this->enum({$paths}, " . $enumClass[$def['enum']] . '::class)', null],
            'map' => isset($def['model'])
                ? ['array', "\$this->mapOfModels({$paths}, {$def['model']}::class)", "@return array<array-key, {$def['model']}> chiave come nel JSON (le chiavi numeriche, es. '1', in PHP diventano int)"]
                : ['array', "\$this->stringMap({$paths})", '@return array<string, string>'],
            'raw' => ['mixed', "\$this->first({$paths})", null],
            'model' => $def['model'] === 'OwnersLookup'
                ? ['?\\Dokicasa\\OwnersLookup', "\\Dokicasa\\OwnersLookup::from(\$this->raw())", null]
                : ['?' . $def['model'], "\$this->model({$paths}, {$def['model']}::class)", null],
            'list' => isset($def['model'])
                ? ['array', "\$this->listOfModels({$paths}, {$def['model']}::class)", "@return list<{$def['model']}>"]
                : match ($def['items'] ?? 'string') {
                    'integer' => ['array', "\$this->intList({$paths})", '@return list<int>'],
                    default => ['array', "\$this->stringList({$paths})", '@return list<string>'],
                },
        };
        $docBlock = $doc ? "    /**\n     * {$desc}\n     *\n     * {$doc}\n     */" : "    /** {$desc} */";
        $methods[] = "{$docBlock}\n    public function {$getter}(): {$returnType}\n    {\n        return {$body};\n    }";
    }
    $trait = $modelTraits[$name] ?? null;
    $traitLine = $trait ? "    use {$trait};\n\n" : '';
    $files["src/Scanner/Model/{$name}.php"] = HEADER . "namespace Dokicasa\\Scanner\\Model;\n\n" . <<<PHP
/**
 * {$model['description']}.
 *
 * Ogni campo ha il suo getter; raw() e get('campo') danno il JSON dell'API cosi' com'e'.
 */
final class {$name} extends AbstractModel
{
{$traitLine}
PHP . implode("\n\n", $methods) . "\n}\n";
}

// ---------------------------------------------------------------- docs/ricerche.md
$md = "# Tipi di ricerca\n\n<!-- GENERATO da spec/scanner.json con `composer generate`: non modificare a mano. -->\n\n";
$md .= "Una classe per ogni tipo, in `Dokicasa\\Scanner\\Request`. I parametri obbligatori vanno nel costruttore\n";
$md .= "(argomenti per nome), quelli facoltativi anche con `with...()`. Tutte le classi accettano in piu'\n";
$md .= "`withWebhook()`, `withCallback()`, `withForceRefresh()` e `withExtra([...])`.\n\n";
$md .= "Specifica: versione {$spec['version']}.\n\n| Classe | Tipo API | Cosa fa |\n|---|---|---|\n";
foreach ($spec['types'] as $slug => $type) {
    $md .= "| [`{$type['class']}`](#" . strtolower($type['class']) . ") | `{$slug}` | {$type['summary']} |\n";
}
foreach ($spec['types'] as $slug => $type) {
    $md .= "\n## {$type['class']}\n\n{$type['summary']}. `POST /api/scanner/{$slug}`, risultato: `{$type['result']}`.\n\n";
    if (!empty($type['omit_common'])) {
        $md .= 'Non accetta: ' . implode(', ', array_map(static fn (string $c): string => "`{$c}`", $type['omit_common'])) . " (con `with...()` non viene inviato).\n\n";
    }
    $md .= "| Parametro PHP | Parametro API | Tipo | Obbligatorio | Descrizione |\n|---|---|---|---|---|\n";
    foreach ($docRows[$slug] ?? [] as $row) {
        $req = match (true) {
            $row['required'] === true, $row['required'] === 'sdk' => 'si',
            is_string($row['required']) && str_starts_with($row['required'], 'without:') => 'se manca `' . substr($row['required'], 8) . '`',
            is_string($row['required']) && str_starts_with($row['required'], 'with:') => 'con `' . substr($row['required'], 5) . '`',
            default => '',
        };
        $md .= "| `\${$row['php']}` | `{$row['name']}` | {$row['type']} | {$req} | {$row['desc']} |\n";
    }
}
$md .= "\n## Valori ammessi\n";
foreach ($spec['enums'] as $name => $enum) {
    $class = isset($existingEnums[$name]) ? $existingEnums[$name] : "Dokicasa\\Scanner\\Enum\\{$name}";
    $md .= "\n### {$name}\n\n{$enum['description']}. `{$class}`\n\n| Caso | Valore | Significato |\n|---|---|---|\n";
    foreach ($enum['values'] as $value => $label) {
        $md .= '| `' . enumCase((string) $value, $label) . "` | `{$value}` | {$label} |\n";
    }
}
$files['docs/ricerche.md'] = $md;

// ---------------------------------------------------------------- scrittura / controllo
$stale = [];
$generatedDirs = ['src/Scanner/Enum', 'src/Scanner/Request', 'src/Scanner/Model'];
foreach ($generatedDirs as $dir) {
    foreach (glob("{$root}/{$dir}/*.php") ?: [] as $existing) {
        $relative = substr($existing, strlen($root) + 1);
        if (!isset($files[$relative]) && str_contains((string) file_get_contents($existing), '// GENERATO da spec/scanner.json')) {
            $stale[] = "{$relative} (non piu' nella specifica)";
            if (!$check) {
                unlink($existing);
            }
        }
    }
}
foreach ($files as $relative => $content) {
    $path = "{$root}/{$relative}";
    if ($check) {
        if (!is_file($path) || file_get_contents($path) !== $content) {
            $stale[] = $relative;
        }
        continue;
    }
    if (!is_dir(dirname($path))) {
        mkdir(dirname($path), 0777, true);
    }
    file_put_contents($path, $content);
}

if ($check) {
    if ($stale !== []) {
        fwrite(STDERR, "File generati non aggiornati (lanciare composer generate):\n- " . implode("\n- ", $stale) . "\n");
        exit(1);
    }
    echo "Classi generate aggiornate (specifica {$spec['version']}).\n";
    exit(0);
}
echo 'Generati ' . count($files) . " file dalla specifica {$spec['version']}.\n";
