<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Tests\Support\Official;
use Tests\Support\PropertyType;
use Tests\Support\SchemaReader;
use Tests\Support\UnitTester;
use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Geometry\Geometry;
use ZdenekGebauer\Ofn\Internal\MetadataReader;
use ZdenekGebauer\Ofn\Internal\PropertyMetadata;

/**
 * Compares attributes of entities with the official schemas in both directions
 */
class CompletenessTest extends Unit
{
    private const string BASE = 'https://ofn.gov.cz/';

    private const string BIN = self::BASE . 'nádoby-na-tříděný-odpad/2022-04-19/schémata/nádoba-na-tříděný-odpad.json';

    private const string CONTAINER = self::RECYCLING_CENTRE . '#/allOf/1/properties/kontejner/items';

    private const string DATA_TYPES = self::BASE . 'základní-datové-typy/2020-07-01/schémata/';

    private const string DIGITAL_OBJECT = self::BASE . 'digitální-objekty/2020-07-01/schémata/digitální-objekt.json';

    private const string NOTICE = self::BASE
        . 'úřední-desky/2021-07-20/schémata/úřední-deska.json#/allOf/1/properties/informace/items';

    private const string PERSON = self::BASE . 'lidé-a-osoby/2020-07-01/schémata/člověk-či-osoba.json';

    private const string RECYCLING_CENTRE = self::BASE . 'sběrné-dvory/2022-04-19/schémata/sběrný-dvůr.json';

    private const array SCALARS = [
        'bool' => 'boolean',
        'float' => 'number',
        'int' => 'integer',
        'string' => 'string',
    ];

    private const string SPORTS_FACILITY = self::BASE . 'sportoviště/2020-07-01/schémata/sportoviště.json';

    // entities of the other standards are only parts of documents
    private const array THEMATIC = [
        'aktuality',
        'nádoby-na-tříděný-odpad',
        'sběrné-dvory',
        'sportoviště',
        'turistické-cíle',
        'události',
        'úřední-desky',
    ];

    private const string TIME = self::BASE . 'časová-specifikace/2020-07-01/schémata/časová-specifikace.json';

    protected UnitTester $tester;

    /** @return iterable<string, array{class-string, string}> */
    public static function provideEntities(): iterable
    {
        $schemas = [
            Accessibility::class => self::BASE . 'bezbariérovost/2020-07-01/schémata/bezbariérovost.json',
            Address::class => self::BASE . 'adresy/2020-07-01/schémata/adresa.json',
            Agenda::class => self::NOTICE . '/allOf/1/properties/agenda/items',
            Admission::class => self::BASE . 'vstupné/2020-07-01/schémata/vstupné.json',
            BinSite::class => self::BIN . '#/allOf/1/properties/stanoviště_pro_nádoby/items',
            CollectionArea::class => self::BIN . '#/allOf/1/properties/svozová_oblast/items',
            Contact::class => self::BASE . 'kontakty/2020-07-01/schémata/kontakt.json',
            DigitalObject::class => self::DIGITAL_OBJECT,
            DisposalFee::class => self::CONTAINER . '/allOf/1/properties/poplatek/items',
            Event::class => self::BASE . 'události/2020-07-01/schémata/událost.json',
            ForeignOrganization::class => self::PERSON,
            Interval::class => self::DATA_TYPES . 'časový-interval.json',
            Location::class => self::BASE . 'umístění/2020-07-01/schémata/umístění.json',
            Money::class => self::DATA_TYPES . 'částka.json',
            NewsItem::class => self::BASE . 'aktuality/2020-07-01/schémata/aktualita.json',
            Notice::class => self::NOTICE,
            NoticeBoard::class => self::BASE . 'úřední-desky/2021-07-20/schémata/úřední-deska.json',
            Organization::class => self::PERSON,
            Person::class => self::PERSON,
            PublicAuthority::class => self::PERSON,
            Quantity::class => self::DATA_TYPES . 'množství.json',
            RecyclingCentre::class => self::RECYCLING_CENTRE,
            Service::class => self::SPORTS_FACILITY . '#/allOf/1/properties/doplňková_služba/items',
            SortedWasteBin::class => self::BIN,
            SpecificFrequency::class => self::TIME . '#/allOf/1/properties/specifická_frekvence/items',
            SportsFacility::class => self::SPORTS_FACILITY,
            TermsOfUse::class => self::DIGITAL_OBJECT . '#/allOf/1/properties/podmínky_užití',
            TimeOfDay::class => self::TIME . '#/allOf/1/properties/časová_doba/items',
            TimeSpecification::class => self::TIME,
            TouristDestination::class => self::BASE . 'turistické-cíle/2020-07-01/schémata/turistický-cíl.json',
            WasteContainer::class => self::CONTAINER,
        ];
        foreach ($schemas as $class => $schema) {
            yield $class => [$class, $schema];
        }
    }

    public function testAllEntitiesAreCompared(): void
    {
        $compared = array_keys(iterator_to_array(self::provideEntities()));
        foreach ((array)glob(__DIR__ . '/../../src/*.php') as $file) {
            $class = __NAMESPACE__ . '\\' . basename((string)$file, '.php');
            if (
                is_subclass_of($class, OfnObject::class)
                && class_exists($class)
                && !new \ReflectionClass($class)->isAbstract()
            ) {
                $this->tester->assertContains($class, $compared);
            }
        }
    }

    /** @param class-string $class */
    #[DataProvider('provideEntities')]
    public function testEntityMatchesSchema(string $class, string $schemaUrl): void
    {
        $metadata = new MetadataReader()->read($class);
        $schema = SchemaReader::describe(SchemaReader::load($schemaUrl), $metadata->types);
        $properties = $this->describeProperties($class);
        foreach (array_keys($schema['properties'], 'list of ', true) as $name) {
            // the schema does not describe items
            $this->tester->assertStringStartsWith('list of ', $properties[$name] ?? '');
            $properties[$name] = 'list of ';
        }

        ksort($properties);
        ksort($schema['properties']);

        $this->tester->assertSame($schema['properties'], $properties);
        $this->tester->assertSame($schema['required'], SchemaReader::sorted($metadata->required));
        $this->tester->assertSame(
            $schema['requiredAny'],
            SchemaReader::sorted(array_merge(...$metadata->requiredAny)),
        );
    }

    /** @param class-string $class */
    #[DataProvider('provideEntities')]
    public function testRootHasContextOfItsSchema(string $class, string $schemaUrl): void
    {
        $context = new MetadataReader()->read($class)->context;
        $standard = explode('/', substr($schemaUrl, strlen(self::BASE)))[0];
        if (!in_array($standard, self::THEMATIC, true) || str_contains($schemaUrl, '#')) {
            $this->tester->assertNull($context);

            return;
        }

        $example = Official::read(dirname($schemaUrl, 2) . '/příklady/1.jsonld');
        $this->tester->assertSame($example['@context'] ?? null, $context?->url);
        $this->tester->assertSame($schemaUrl, $context?->schema);
    }

    /** @param class-string<\UnitEnum> $name */
    private function describeEnum(string $name): string
    {
        $prefixes = [];
        foreach (new \ReflectionEnum($name)->getCases() as $case) {
            $value = $case instanceof \ReflectionEnumBackedCase ? (string)$case->getBackingValue() : '';
            $prefixes[] = substr($value, 0, (int)strrpos($value, '/'));
        }

        $this->tester->assertCount(1, array_unique($prefixes));

        return 'string iri ^' . str_replace([':', '.'], ['\:', '\.'], $prefixes[0] ?? '') . '/.*$';
    }

    /**
     * @param class-string $class
     * @return array<string, string>
     */
    private function describeProperties(string $class): array
    {
        return array_map(function (PropertyMetadata $property): string {
            $type = PropertyType::of($property);

            return ($type->isList ? 'list of ' : '') . $this->describeType($type->names, $property->attribute);
        }, new MetadataReader()->read($class)->properties);
    }

    /** @param non-empty-list<string> $names */
    private function describeType(array $names, Property $attribute): string
    {
        $name = $names[0];

        return match (true) {
            isset(self::SCALARS[$name]) => trim(
                self::SCALARS[$name] . ' ' . ($attribute->iri ? 'iri ' : '') . $attribute->pattern,
            ),
            $name === Text::class => 'text',
            $name === Moment::class => 'moment',
            $name === Geometry::class => 'geometry',
            enum_exists($name) => $this->describeEnum($name),
            default => 'object ' . implode('|', SchemaReader::sorted(array_merge(...array_map(
                static fn(string $class): array => class_exists($class)
                    ? new MetadataReader()->read($class)->types
                    : [$class],
                $names,
            )))),
        };
    }
}
