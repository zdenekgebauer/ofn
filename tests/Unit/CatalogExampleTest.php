<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Test\Unit;
use Tests\Support\Documents;
use Tests\Support\Official;
use Tests\Support\SchemaReader;
use Tests\Support\UnitTester;
use ZdenekGebauer\Ofn\Internal\OfficialSchemas;

/**
 * Runs examples/catalog/build.php and checks its files by schemas of DCAT-AP-CZ
 */
class CatalogExampleTest extends Unit
{
    private const array SCHEMAS = [
        'Datová sada' => 'https://ofn.gov.cz/dcat-ap-cz-otevřená-data/2026-09-23/datová-sada/schéma.json',
        'Katalog' => 'https://ofn.gov.cz/dcat-ap-cz-rozhraní-katalogů-dat/2026-09-23/katalog/schéma.json',
        'Série datových sad' => 'https://ofn.gov.cz/dcat-ap-cz-otevřená-data/2026-09-23/série-datových-sad/schéma.json',
    ];

    protected UnitTester $tester;

    public function testFiles(): void
    {
        $directory = sys_get_temp_dir() . '/' . uniqid('ofn-catalog-', true);
        mkdir($directory);
        $this->tester->assertSame("5 files\n", $this->build($directory));

        $schemas = new OfficialSchemas(Official::DIRECTORY);
        $records = [];
        foreach ((array)glob($directory . '/*') as $file) {
            $content = (string)file_get_contents((string)$file);
            unlink((string)$file);
            Documents::save('katalog-' . basename((string)$file, '.jsonld'), $content);
            $record = json_decode($content, true);
            $this->tester->assertIsArray($record);
            $iri = $record['iri'] ?? '';
            $type = $record['typ'] ?? '';
            $this->tester->assertIsString($iri);
            $this->tester->assertIsString($type);
            $this->tester->assertSame('https://www.mojeobec.cz/opendata/' . basename((string)$file), $iri);
            $this->tester->assertEquals([], $schemas->check(json_decode($content), self::SCHEMAS[$type] ?? '', ''));
            $records[$iri] = $record;
        }

        rmdir($directory);
        $catalog = $records['https://www.mojeobec.cz/opendata/katalog.jsonld'] ?? [];
        $this->tester->assertSame($catalog['iri'] ?? null, $catalog['přístupový_bod'] ?? '');
        $datasets = $catalog['datová_sada'] ?? [];
        $this->tester->assertIsArray($datasets);
        unset($records['https://www.mojeobec.cz/opendata/katalog.jsonld']);
        $this->tester->assertEqualsCanonicalizing(array_keys($records), $datasets);
        $series = array_filter(array_column($records, 'je_součástí'), is_string(...));
        $this->tester->assertCount(2, $series);
        foreach ($series as $iri) {
            $this->tester->assertSame('Série datových sad', $records[$iri]['typ'] ?? null);
        }
    }

    public function testGuideHasRequiredProperties(): void
    {
        $guide = (string)file_get_contents(__DIR__ . '/../../docs/katalogizace.md');
        $schemas = array_map(Official::read(...), self::SCHEMAS);
        $distribution = SchemaReader::load(
            self::SCHEMAS['Datová sada'] . '#/properties/distribuce/items/anyOf/0',
        );
        foreach ($schemas + [
            'Distribuce (soubor)' => $distribution,
        ] as $record => $schema) {
            $required = is_array($schema) && is_array($schema['required'] ?? null) ? $schema['required'] : [];
            $names = array_diff(array_filter($required, is_string(...)), ['@context']);
            $this->tester->assertNotEmpty($names);
            $this->tester->assertStringContainsString(
                sprintf("\n| %s | `%s` |\n", $record, implode('`, `', $names)),
                $guide,
            );
        }
    }

    public function testMissingDirectory(): void
    {
        $this->tester->assertStringStartsWith('Usage: ', $this->build('/missing'));
    }

    private function build(string $directory): string
    {
        $script = escapeshellarg(__DIR__ . '/../../examples/catalog/build.php');

        return (string)shell_exec(PHP_BINARY . ' ' . $script . ' ' . escapeshellarg($directory) . ' 2>&1');
    }
}
