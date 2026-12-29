<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Test\Unit;
use Tests\Support\Difference;
use Tests\Support\Documents;
use Tests\Support\Hydrator;
use Tests\Support\Official;
use Tests\Support\UnitTester;
use ZdenekGebauer\Ofn\Attribute\Context;
use ZdenekGebauer\Ofn\Internal\MetadataReader;
use ZdenekGebauer\Ofn\Internal\Normalizer;
use ZdenekGebauer\Ofn\Internal\OfficialSchemas;

/**
 * Official examples have to conform to their schemas, except for the known errors
 */
class OfficialExamplesTest extends Unit
{
    // value types without an entity: a text, a moment and a unit price, which no other standard refers to
    private const array ENTITIES = [
        'adresy' => [Address::class],
        'aktuality' => [NewsItem::class],
        'bezbariérovost' => [Accessibility::class],
        'digitální-objekty' => [DigitalObject::class],
        'kontakty' => [Contact::class],
        'lidé-a-osoby' => [Person::class, Organization::class, ForeignOrganization::class, PublicAuthority::class],
        'množství' => [Quantity::class],
        'nádoby-na-tříděný-odpad' => [SortedWasteBin::class],
        'sběrné-dvory' => [RecyclingCentre::class],
        'sportoviště' => [SportsFacility::class],
        'turistické-cíle' => [TouristDestination::class],
        'události' => [Event::class],
        'umístění' => [Location::class],
        'vstupné' => [Admission::class],
        'úřední-desky' => [NoticeBoard::class],
        'časová-specifikace' => [TimeSpecification::class],
        'časový-interval' => [Interval::class],
        'částka' => [Money::class],
    ];

    private const array SCHEMAS = [
        'adresy' => 'adresa',
        'aktuality' => 'aktualita',
        'bezbariérovost' => 'bezbariérovost',
        'digitální-objekty' => 'digitální-objekt',
        'kontakty' => 'kontakt',
        'lidé-a-osoby' => 'člověk-či-osoba',
        'nádoby-na-tříděný-odpad' => 'nádoba-na-tříděný-odpad',
        'sběrné-dvory' => 'sběrný-dvůr',
        'sportoviště' => 'sportoviště',
        'turistické-cíle' => 'turistický-cíl',
        'události' => 'událost',
        'umístění' => 'umístění',
        'vstupné' => 'vstupné',
        'věc' => 'věc',
        'úřední-desky' => 'úřední-deska',
        'časová-specifikace' => 'časová-specifikace',
    ];

    protected UnitTester $tester;

    /** Entities filled with data of examples have to create the same documents, except for the known differences */
    public function testEntitiesCreateExamples(): void
    {
        $known = $this->known('example-differences.json');
        $invalid = $this->known('example-errors.json');
        $hydrator = new Hydrator();
        $normalizer = new Normalizer();
        $found = [];
        $count = 0;
        foreach ((array)glob(Official::DIRECTORY . '/ofn.gov.cz/*/*/příklady/*.jsonld') as $file) {
            [$standard, , , $example] = array_slice(explode('/', (string)$file), -4);
            $data = json_decode((string)file_get_contents((string)$file), true);
            $this->tester->assertIsArray($data);
            foreach (array_is_list($data) ? $data : [$data] as $index => $item) {
                $this->tester->assertIsArray($item);
                $class = $this->entity($standard, $example, $item);
                if ($class === null) {
                    continue;
                }

                $count++;
                $entity = $hydrator->create($class, $item);
                $name = $standard . '/' . $example;
                $isRoot = $entity instanceof Thing && new MetadataReader()->read($class)->context instanceof Context;
                $actual = match (true) {
                    !$isRoot => $normalizer->normalize($entity) + array_intersect_key($item, [
                        '@context' => 1,
                    ]),
                    isset($invalid[$name]) => $normalizer->normalizeRoot($entity),
                    default => Documents::generate(
                        'příklad-' . $standard . '-' . basename($example, '.jsonld') . '-' . $index,
                        $entity,
                    ),
                };
                $actual = json_decode((string)json_encode($actual), true);
                $this->tester->assertIsArray($actual);
                foreach (Difference::find($item, $actual) as $difference) {
                    $found[$name][] = '[' . $index . '] ' . $difference;
                }
            }
        }

        $this->tester->assertSame(68, $count);
        $this->tester->assertSame($known, $found);
    }

    public function testExamples(): void
    {
        $schemas = new OfficialSchemas(Official::DIRECTORY);
        $found = [];
        $files = array_map(strval(...), (array)glob(Official::DIRECTORY . '/ofn.gov.cz/*/*/příklady/*.jsonld'));
        foreach ($files as $file) {
            [$standard, $version, , $example] = array_slice(explode('/', $file), -4);
            $dataType = str_replace(['-nespecifikovaný', '-otevřený'], '', basename($example, '.jsonld'));
            $name = self::SCHEMAS[$standard] ?? $dataType;
            $schema = 'https://ofn.gov.cz/' . $standard . '/' . $version . '/schémata/' . $name . '.json';
            $data = json_decode((string)file_get_contents($file));
            foreach (is_array($data) ? array_values($data) : [$data] as $index => $item) {
                foreach ($schemas->check($item, $schema, is_array($data) ? '/' . $index : '') as $violation) {
                    $found[$standard . '/' . $example][] = $violation->path . ' ' . $violation->message;
                }
            }
        }

        $this->tester->assertCount(68, $files);
        $this->tester->assertSame($this->known('example-errors.json'), $found);
    }

    /**
     * @param array<mixed> $item
     * @return class-string<OfnObject>|null
     */
    private function entity(string $standard, string $example, array $item): ?string
    {
        $dataType = str_replace('-otevřený', '', basename($example, '.jsonld'));
        $classes = self::ENTITIES[$standard] ?? self::ENTITIES[$dataType] ?? [];

        return array_find(
            $classes,
            static fn(string $class): bool => count($classes) === 1
                || new MetadataReader()->read($class)->types === (array)($item['typ'] ?? []),
        );
    }

    /** @return array<string, mixed> found values by the example */
    private function known(string $file): array
    {
        $data = json_decode((string)file_get_contents(__DIR__ . '/../Support/Data/' . $file), true);
        $known = [];
        foreach (is_array($data) ? $data : [] as $example => $error) {
            $known[(string)$example] = is_array($error) ? $error['errors'] ?? null : null;
        }

        return $known;
    }
}
