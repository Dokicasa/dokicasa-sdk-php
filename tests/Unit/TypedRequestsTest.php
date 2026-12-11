<?php

declare(strict_types=1);

namespace Dokicasa\Tests\Unit;

use Dokicasa\Exception\InvalidRequestException;
use Dokicasa\Scanner\Enum\CatastoType;
use Dokicasa\Scanner\Enum\FormatoMappa;
use Dokicasa\Scanner\Enum\MappaTipoRichiesta;
use Dokicasa\Scanner\Enum\TipoFoglio;
use Dokicasa\Scanner\Enum\TipoNota;
use Dokicasa\Scanner\Enum\TipoVisura;
use Dokicasa\Scanner\Request\AbstractScanRequest;
use Dokicasa\Scanner\Request\Catasto;
use Dokicasa\Scanner\Request\ElaboratoPlanimetrico;
use Dokicasa\Scanner\Request\IspezioneCatasto;
use Dokicasa\Scanner\Request\ListAddresses;
use Dokicasa\Scanner\Request\MappaCatasto;
use Dokicasa\Scanner\Request\NotaTaxData;
use Dokicasa\Scanner\Request\VisuraCatasto;
use Dokicasa\Scanner\Request\VisuraTaxData;
use Dokicasa\ScanType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class TypedRequestsTest extends TestCase
{
    private static function visura(): VisuraCatasto
    {
        return new VisuraCatasto(comune: 'Roma', provincia: 'RM', foglio: '123', particella: '45', tipoVisura: TipoVisura::Analitica);
    }

    /** @return array<string, string> */
    private static function errorsOf(callable $build): array
    {
        try {
            $build();
        } catch (InvalidRequestException $e) {
            return $e->errors();
        }
        self::fail('attesa InvalidRequestException');
    }

    #[Test]
    public function produce_i_parametri_dell_api(): void
    {
        $req = self::visura()->withSubalterno('7');

        self::assertSame(ScanType::VisuraCatasto, $req->type());
        self::assertSame(
            ['comune' => 'Roma', 'provincia' => 'RM', 'foglio' => '123', 'particella' => '45', 'tipo_visura' => 'ANALITICA', 'subalterno' => '7'],
            $req->toArray(),
        );
        self::assertSame($req->toArray(), $req->jsonSerialize());
    }

    #[Test]
    public function gli_enum_si_possono_passare_come_stringa(): void
    {
        $req = new VisuraCatasto(comune: 'Roma', provincia: 'RM', foglio: '1', particella: '2', tipoVisura: 'sintetica');

        self::assertSame(TipoVisura::Sintetica, $req->getTipoVisura());
        self::assertSame('SINTETICA', $req->toArray()['tipo_visura']);
    }

    #[Test]
    public function i_parametri_sbagliati_si_scoprono_prima_della_chiamata(): void
    {
        $errors = self::errorsOf(static fn () => new VisuraCatasto(comune: '', provincia: 'RM', foglio: '12345', particella: '45', tipoVisura: 'BELLA'));

        self::assertSame('obbligatorio', $errors['comune']);
        self::assertStringContainsString('da 1 a 4 caratteri', $errors['foglio']);
        self::assertStringContainsString('ammessi: ANALITICA, SINTETICA, COMPLETA', $errors['tipo_visura']);
    }

    #[Test]
    public function il_messaggio_dell_eccezione_elenca_i_campi(): void
    {
        try {
            new VisuraCatasto(comune: 'Roma', provincia: 'RM', foglio: '1', particella: 'abc', tipoVisura: TipoVisura::Analitica);
            self::fail('attesa InvalidRequestException');
        } catch (InvalidRequestException $e) {
            self::assertSame('INVALID_REQUEST', $e->getErrorCode());
            self::assertSame('visura-catasto', $e->scanType);
            self::assertStringStartsWith('Parametri non validi per visura-catasto: particella:', $e->getMessage());
        }
    }

    #[Test]
    public function il_subalterno_zero_vale_per_catasto_ma_non_per_i_pdf(): void
    {
        $catasto = new Catasto(comune: 'Roma', foglio: '1', particella: '2', searchCatastoType: CatastoType::Fabbricati, subalterno: '0');
        self::assertSame('0', $catasto->getSubalterno());

        $errors = self::errorsOf(static fn () => self::visura()->withSubalterno('000'));
        self::assertArrayHasKey('subalterno', $errors);
    }

    #[Test]
    public function la_mappa_a4_non_si_puo_chiedere_col_foglio_intero(): void
    {
        $build = static fn (FormatoMappa $formato) => new MappaCatasto(
            comune: 'Roma',
            provincia: 'RM',
            foglio: '1',
            particella: '2',
            tipoRichiesta: MappaTipoRichiesta::Attualita,
            tipoFoglio: TipoFoglio::Intero,
            formato: $formato,
        );

        self::assertSame('A3', $build(FormatoMappa::A3)->toArray()['formato']);
        self::assertStringContainsString('A4 non e\' consentito', self::errorsOf(static fn () => $build(FormatoMappa::A4))['formato']);
    }

    #[Test]
    public function visura_per_soggetto_vuole_il_codice_fiscale_o_la_scelta(): void
    {
        $errors = self::errorsOf(static fn () => new VisuraTaxData(provincia: 'RM', tipoVisura: TipoVisura::Analitica));
        self::assertSame('obbligatorio se manca selected_value', $errors['tax_code']);

        $req = new VisuraTaxData(provincia: 'RM', tipoVisura: TipoVisura::Analitica, selectedValue: '12#ROSSI#MARIO#X#RSSMRA80A01H501U');
        self::assertArrayNotHasKey('tax_code', $req->toArray());
    }

    #[Test]
    public function elaborato_passo_due_vuole_formato_e_tipo(): void
    {
        $step1 = new ElaboratoPlanimetrico(comune: 'Roma', provincia: 'RM', foglio: '1', particella: '2');
        self::assertSame([], array_diff_key(['formato' => 1, 'tipo_richiesta' => 1], self::errorsOf(static fn () => $step1->withElaboratoPlanimetrico('E1'))));
    }

    #[Test]
    public function le_note_per_soggetto_mandano_privilegi_agrari_come_li_vuole_l_api(): void
    {
        $req = new NotaTaxData(taxData: 'RSSMRA80A01H501U', comune: 'Roma', provincia: 'RM', numeroRegistroParticolare: '1', annoRegistro: '2020', tipoNota: TipoNota::PrivilegiAgrari);
        self::assertSame('PRIVILEGI AGRARI', $req->toArray()['tipo_nota']);

        $back = NotaTaxData::fromArray($req->toArray());
        self::assertSame(TipoNota::PrivilegiAgrari, $back->getTipoNota());
    }

    #[Test]
    public function l_ispezione_su_immobile_chiede_comune_e_provincia(): void
    {
        // l'API non li valida ma senza non trova la conservatoria (422 CONSERVATORIA_NOT_FOUND)
        $errors = self::errorsOf(static fn () => IspezioneCatasto::fromArray(['foglio' => '1', 'particella' => '2']));
        self::assertSame(['comune' => 'obbligatorio', 'provincia' => 'obbligatorio'], $errors);
    }

    #[Test]
    public function le_richieste_sono_immutabili(): void
    {
        $base = self::visura();
        $copy = $base->withSubalterno('3')->withWebhook('https://example.com/hook');

        self::assertNull($base->getSubalterno());
        self::assertNull($base->getWebhook());
        self::assertSame('3', $copy->getSubalterno());

        self::errorsOf(static fn () => $base->withFoglio('troppo-lungo'));
        self::assertSame('123', $base->getFoglio());
    }

    #[Test]
    public function parametri_comuni_ed_extra(): void
    {
        $req = self::visura()
            ->withWebhook('https://example.com/hook')
            ->withCallback('https://example.com/cb')
            ->withForceRefresh()
            ->withExtra(['parametro_nuovo' => 1, 'foglio' => 'IGNORATO']);

        $params = $req->toArray();
        self::assertSame('https://example.com/hook', $params['webhook']);
        self::assertSame('https://example.com/cb', $params['callback']);
        self::assertTrue($params['force_refresh']);
        self::assertSame(1, $params['parametro_nuovo']);
        self::assertSame('123', $params['foglio'], 'i parametri tipizzati vincono su quelli extra');
    }

    #[Test]
    public function from_array_converte_i_tipi_e_tiene_le_chiavi_sconosciute(): void
    {
        $req = ListAddresses::fromArray(['indirizzo' => 'Via Roma', 'comune' => 'Roma', 'provincia' => 'RM', 'numero_civico' => 12, 'owners_max_units' => '50', 'with_owners' => '1', 'civico_a' => '20', 'webhook' => 'https://x.it']);

        self::assertSame('12', $req->getNumeroCivico());
        self::assertSame(50, $req->getOwnersMaxUnits());
        self::assertTrue($req->getWithOwners());
        self::assertSame(['civico_a' => '20'], $req->getExtra());
        self::assertSame('https://x.it', $req->getWebhook());
    }

    #[Test]
    public function from_array_segnala_mancanti_e_tipi_sbagliati_insieme(): void
    {
        $errors = self::errorsOf(static fn () => ListAddresses::fromArray(['indirizzo' => 'Via Roma', 'owners_max_units' => 'tanti']));

        self::assertSame('obbligatorio', $errors['comune']);
        self::assertSame('obbligatorio', $errors['provincia']);
        self::assertStringStartsWith('tipo non valido', $errors['owners_max_units']);
    }

    #[Test]
    public function owners_max_units_resta_fra_1_e_200(): void
    {
        $base = new ListAddresses(indirizzo: 'Via Roma', comune: 'Roma', provincia: 'RM');
        self::assertSame(200, $base->withOwnersMaxUnits(200)->getOwnersMaxUnits());
        self::assertSame('da 1 a 200', self::errorsOf(static fn () => $base->withOwnersMaxUnits(201))['owners_max_units']);
    }

    /** @return iterable<string, array{class-string<AbstractScanRequest>, array<string, mixed>}> */
    public static function everyType(): iterable
    {
        $spec = json_decode((string) file_get_contents(__DIR__ . '/../../spec/scanner.json'), true, 512, JSON_THROW_ON_ERROR);
        self::assertIsArray($spec);
        self::assertIsArray($spec['types']);
        self::assertIsArray($spec['enums']);
        $samples = ['foglio' => '1', 'particella' => '2', 'anno_registro' => '2020', 'numero_registro_particolare' => '10', 'provincia' => 'RM', 'month' => 7, 'year' => 2026];
        foreach ($spec['types'] as $slug => $type) {
            self::assertIsArray($type);
            self::assertIsArray($type['params']);
            $params = [];
            foreach ($type['params'] as $param) {
                self::assertIsArray($param);
                $name = $param['name'];
                self::assertIsString($name);
                if ($param['required'] !== true && $param['required'] !== 'sdk') {
                    continue;
                }
                if ($param['type'] === 'enum') {
                    self::assertIsString($param['enum']);
                    $enum = $spec['enums'][$param['enum']] ?? null;
                    self::assertIsArray($enum);
                    self::assertIsArray($enum['values']);
                    $params[$name] = (string) array_key_first($enum['values']);
                } else {
                    $params[$name] = $samples[$name] ?? match ($param['type']) {
                        'integer' => $param['min'] ?? 1,
                        'number' => is_int($param['min'] ?? null) || is_float($param['min'] ?? null) ? (float) $param['min'] : 1.0,
                        'list' => ['1'],
                        default => 'Valore',
                    };
                }
            }
            if ($slug === 'visura-tax-data') {
                $params['tax_code'] = 'RSSMRA80A01H501U';
            }
            $class = 'Dokicasa\\Scanner\\Request\\' . (is_string($type['class']) ? $type['class'] : '');
            self::assertTrue(is_subclass_of($class, AbstractScanRequest::class), "classe {$class} mancante");
            yield (string) $slug => [$class, $params];
        }
    }

    /**
     * @param class-string<AbstractScanRequest> $class
     * @param array<string, mixed> $params
     */
    #[Test]
    #[DataProvider('everyType')]
    public function ogni_tipo_della_specifica_ha_la_sua_classe(string $class, array $params): void
    {
        $req = $class::fromArray($params);

        self::assertSame($req->type()->value, $class::scanType()->value);
        self::assertEquals($params, $req->toArray());
        self::assertEquals($req, $class::fromArray($req->toArray()));
    }
}
