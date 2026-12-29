<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Tests\Support\Entity\Stop;
use Tests\Support\UnitTester;
use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Geometry\BoundingBox;
use ZdenekGebauer\Ofn\Geometry\Geometry;
use ZdenekGebauer\Ofn\Geometry\GeometryFactory;
use ZdenekGebauer\Ofn\Internal\Rule\StringRule;

class ValidatorTest extends Unit
{
    private const string GEOMETRY = '/umístění/geometrie/coordinates';

    protected UnitTester $tester;

    /** @return array<string, array{string, list<string>}> */
    public static function provideGeometries(): array
    {
        $clockwise = '[[0,0],[9,9],[9,0],[0,0]]';
        $counterclockwise = '[[0,0],[9,0],[9,9],[0,0]]';

        return [
            'altitude' => ['{"type":"Point","coordinates":[18,49,1e999]}', ['error invalid_number ' . self::GEOMETRY]],
            'finite altitude' => ['{"type":"Point","coordinates":[18,49,250]}', []],
            'flat ring' => [
                '{"type":"Polygon","coordinates":[[[1,1],[2,2],[3,3],[1,1]],[[1,1],[2,2],[3,3],[1,1]]]}',
                [],
            ],
            'small clockwise ring' => [
                '{"type":"Polygon","coordinates":[[[18.01,49.69],[18.01,49.691],[18.011,49.691],[18.01,49.69]]]}',
                ['warning ring_orientation ' . self::GEOMETRY . '/0'],
            ],
            'small ring' => [
                '{"type":"Polygon","coordinates":[[[18.01,49.69],[18.011,49.69],[18.011,49.691],[18.01,49.69]]]}',
                [],
            ],
            'hole clockwise' => ['{"type":"Polygon","coordinates":[' . $counterclockwise . ',' . $clockwise . ']}', []],
            'hole not closed' => [
                '{"type":"Polygon","coordinates":[' . $counterclockwise . ',[[0,0],[9,0],[9,9],[1,0]]]}',
                ['error ring_not_closed ' . self::GEOMETRY . '/1'],
            ],
            'hole orientation' => [
                '{"type":"Polygon","coordinates":[' . $counterclockwise . ',' . $counterclockwise . ']}',
                ['warning ring_orientation ' . self::GEOMETRY . '/1'],
            ],
            'latitude' => [
                '{"type":"Point","coordinates":[18,118]}',
                ['error coordinates_out_of_range ' . self::GEOMETRY],
            ],
            'limits' => ['{"type":"MultiPoint","coordinates":[[180,90],[-180,-90]]}', []],
            'longitude' => [
                '{"type":"MultiPoint","coordinates":[[18,49],[-181,49]]}',
                ['error coordinates_out_of_range ' . self::GEOMETRY . '/1'],
            ],
            'not closed' => [
                '{"type":"MultiPolygon","coordinates":[[' . $counterclockwise . '],[[[0,0],[9,9],[9,0],[1,0]]]]}',
                ['error ring_not_closed ' . self::GEOMETRY . '/1/0'],
            ],
            'orientation' => [
                '{"type":"Polygon","coordinates":[' . $clockwise . ']}',
                ['warning ring_orientation ' . self::GEOMETRY . '/0'],
            ],
            'short line' => [
                '{"type":"MultiLineString","coordinates":[[[1,2],[3,4]],[[1,2]]]}',
                ['error line_too_short ' . self::GEOMETRY . '/1'],
            ],
            'short line with wrong position' => [
                '{"type":"LineString","coordinates":[[1,99]]}',
                [
                    'error line_too_short ' . self::GEOMETRY,
                    'error coordinates_out_of_range ' . self::GEOMETRY . '/0',
                ],
            ],
            'short ring' => [
                '{"type":"Polygon","coordinates":[[[0,0],[9,9],[0,0]]]}',
                ['error ring_too_short ' . self::GEOMETRY . '/0'],
            ],
        ];
    }

    /** @return array<string, array{string, bool}> */
    public static function provideIris(): array
    {
        return [
            'diacritics' => ['https://www.mojeobec.cz/zdroj/úřední-deska', true],
            'encoded' => ['https://www.mojeobec.cz/%C3%BA?a=b&c=[d]#e', true],
            'fragment only' => ['#a', false],
            'invalid encoding' => ['https://www.mojeobec.cz/%C', false],
            'http inside' => ['urn:example:https:a', true],
            'no host' => ['https:///urad', false],
            'no slashes' => ['https:www.mojeobec.cz', false],
            'no slashes in upper case' => ['HTTPS:www.mojeobec.cz', false],
            'port' => ['HTTP://localhost:8080', true],
            'relative' => ['/urad/12-rozpocet', false],
            'space' => ['https://www.mojeobec.cz/a b', false],
            'trailing line' => ["https://www.mojeobec.cz/\n", false],
            'urn' => ['urn:isbn:0451450523', true],
            'without scheme' => ['www.mojeobec.cz', false],
            'wrong port' => ['https://www.mojeobec.cz:a/', false],
        ];
    }

    /** @return array<string, array{string, bool}> */
    public static function provideLanguages(): array
    {
        return [
            'cs-CZ' => ['cs-CZ', true],
            'de' => ['de', true],
            'empty' => ['', false],
            'private' => ['x-local', true],
            'too long' => ['ceskyjazyk', false],
            'trailing line' => ["de\n", false],
            'underscore' => ['cs_CZ', false],
            'word' => ['česky', false],
            'zh-Hant-TW' => ['zh-Hant-TW', true],
        ];
    }

    public function testCustomGeometryIsNotChecked(): void
    {
        $stop = $this->createStop();
        $stop->location = new Location();
        $stop->location->geometry = new class() implements Geometry {
            /** @return array{type: string, coordinates: list<mixed>} */
            public function toGeoJson(): array
            {
                return [
                    'type' => 'Point',
                    'coordinates' => [],
                ];
            }
        };
        $this->tester->assertSame([], $this->validate($stop));
    }

    public function testExpectedArea(): void
    {
        $area = new BoundingBox(west: 12.0, south: 48.5, east: 19.0, north: 51.1);
        $swapped = '{"type":"Point","coordinates":[49.7,18.0]}';
        $this->tester->assertSame(
            ['warning outside_expected_area ' . self::GEOMETRY],
            $this->validateGeometry($swapped, $area),
        );
        $this->tester->assertSame([], $this->validateGeometry($swapped, null));
        $corners = '{"type":"MultiPoint","coordinates":[[12,48.5],[19,51.1]]}';
        $this->tester->assertSame([], $this->validateGeometry($corners, $area));
        $outside = '{"type":"MultiPoint","coordinates":[[11,50],[20,50],[15,48],[15,52]]}';
        $this->tester->assertCount(4, $this->validateGeometry($outside, $area));
        $this->tester->assertSame(
            ['error coordinates_out_of_range ' . self::GEOMETRY],
            $this->validateGeometry('{"type":"Point","coordinates":[18,99]}', $area),
        );
    }

    public function testFormats(): void
    {
        $contact = new Contact('https://a.cz/', Text::cs('Úřad'));
        $contact->phone = '+420556000000';
        $contact->mobile = 'tel:+420 556';
        $contact->email = 'mailto:urad@mojeobec.cz';
        $this->tester->assertSame(
            ['error invalid_iri /mobil', 'error invalid_format /telefon'],
            $this->validate($contact),
        );
    }

    /** @param list<string> $expected */
    #[DataProvider('provideGeometries')]
    public function testGeometry(string $geoJson, array $expected): void
    {
        $this->tester->assertSame($expected, $this->validateGeometry($geoJson, null));
    }

    public function testInterval(): void
    {
        $start = Moment::dateTime(new \DateTimeImmutable('2026-07-20T18:00:00+02:00'));
        $end = Moment::dateTime(new \DateTimeImmutable('2026-07-20T17:00:00+02:00'));
        $stop = $this->createStop();
        $stop->operation = new Interval($start, $end);
        $this->tester->assertSame(['error interval_reversed /provoz'], $this->validate($stop));

        $stop->operation = new Interval($start, Moment::unspecified());
        $this->tester->assertSame([], $this->validate($stop));
    }

    public function testInvalidEncodingAndNumbers(): void
    {
        $stop = $this->createStop();
        $stop->iri = "a:\xFF";
        $stop->name = Text::cs("\xFF");
        $stop->created = Moment::date(new \DateTimeImmutable()->setDate(20226, 1, 1));
        $stop->price = NAN;
        $this->tester->assertSame(
            [
                'error invalid_date /vytvořeno',
                'error invalid_encoding /iri',
                'error invalid_encoding /název',
                'error invalid_number /poplatek',
            ],
            $this->validate($stop),
        );
    }

    #[DataProvider('provideIris')]
    public function testIri(string $iri, bool $isValid): void
    {
        $stop = $this->createStop();
        $stop->iri = $iri;
        $this->tester->assertSame($isValid ? [] : ['error invalid_iri /iri'], $this->validate($stop));
    }

    #[DataProvider('provideLanguages')]
    public function testLanguageCode(string $language, bool $isValid): void
    {
        $stop = $this->createStop();
        $stop->name = new Text([
            'cs' => 'Náves',
            $language => 'Platz',
        ]);
        $this->tester->assertSame($isValid ? [] : ['error invalid_language_code /název'], $this->validate($stop));
    }

    public function testListIsReadGradually(): void
    {
        $alive = [];
        $entities = (function () use (&$alive): \Generator {
            for ($i = 0; $i < 3; $i++) {
                $stop = $this->createStop();
                $stop->iri = $i === 1 ? 'relative' : $stop->iri;
                $alive[] = \WeakReference::create($stop);
                yield 'same key' => $stop;
                unset($stop);
                $previous = $alive[$i - 1] ?? null;
                $this->tester->assertNull($previous?->get());
            }
        })();
        $violations = new Validator()->validateList($entities);
        $this->tester->assertCount(1, $violations);
        $this->tester->assertSame('/1/iri', $violations[0]->path);
    }

    public function testLocationWithoutPlace(): void
    {
        $stop = $this->createStop();
        $stop->location = new Location();
        $stop->location->building = Text::cs('Obecní úřad');
        $this->tester->assertSame(['error missing_required_any /umístění'], $this->validate($stop));

        $stop->location->name = Text::cs('Náves');
        $this->tester->assertSame([], $this->validate($stop));
    }

    public function testMessages(): void
    {
        $stop = $this->createStop();
        $stop->name = null;
        $violation = new Validator()->validate($stop)[0];
        $this->tester->assertSame(Severity::WARNING, $violation->severity);
        $this->tester->assertSame(ViolationCode::MISSING_RECOMMENDED, $violation->code);
        $this->tester->assertSame('Property "název" is recommended', $violation->message);
    }

    public function testMessagesOfRings(): void
    {
        $stop = $this->createStop();
        $stop->location = new Location();
        $stop->location->geometry = GeometryFactory::fromGeoJson(
            '{"type":"Polygon","coordinates":[[[0,0],[9,9],[9,0],[0,0]],[[0,0],[9,0],[9,9],[0,0]]]}',
        );
        $this->tester->assertSame(
            ['Exterior ring should be counterclockwise', 'Hole should be clockwise'],
            array_map(
                static fn(Violation $violation): string => $violation->message,
                new Validator()->validate($stop),
            ),
        );
    }

    public function testMoneyAndUrls(): void
    {
        $stop = $this->createStop();
        $stop->fare = new Money(20, 'CZK');
        $stop->urls = ['https://a.cz/', '', '/b'];
        $this->tester->assertSame(
            ['error invalid_format /jízdné/měna', 'error invalid_iri /stránky/1'],
            $this->validate($stop),
        );

        $stop->fare = new Money(20, 'http://publications.europa.eu/resource/authority/currency/C K');
        $stop->urls = [];
        $this->tester->assertSame(['error invalid_iri /jízdné/měna'], $this->validate($stop));
    }

    public function testNumericLanguageCode(): void
    {
        $stop = $this->createStop();
        $stop->name = new Text([
            'cs' => 'Náves',
            1 => 'Platz',
        ]);
        $this->tester->assertSame(['error invalid_language_code /název'], $this->validate($stop));
    }

    public function testPatternWithDelimiter(): void
    {
        $property = new Property('kód', '^a~b$');
        $this->tester->assertSame([], iterator_to_array(StringRule::check('a~b', $property, '')));
        $this->tester->assertCount(1, iterator_to_array(StringRule::check('a', $property, '')));
    }

    public function testRecommendedProperties(): void
    {
        $this->tester->assertSame(
            ['warning missing_recommended /iri', 'warning missing_recommended /název'],
            $this->validate(new Stop()),
        );
    }

    public function testRecommendedPropertiesInList(): void
    {
        $violations = new Validator()->validateList([$this->createStop(), new Stop(), new Stop()]);
        $this->tester->assertSame(
            ['/1/iri', '/1/název', '/2/iri', '/2/název'],
            array_map(static fn(Violation $violation): string => $violation->path, $violations),
        );
    }

    public function testRequiredLanguage(): void
    {
        $stop = $this->createStop();
        $stop->name = new Text([
            'de' => 'Platz',
            'en' => '',
        ]);
        $stop->description = new Text([
            'en' => 'Square',
        ]);
        $this->tester->assertSame(['error missing_language /název'], $this->validate($stop));
    }

    private function createStop(): Stop
    {
        return new Stop('https://www.mojeobec.cz/zastávka', Text::cs('Náves'));
    }

    /** @return list<string> */
    private function validate(Thing $entity, ?BoundingBox $area = null): array
    {
        return array_map(
            static fn(Violation $violation): string => $violation->severity->value . ' ' . $violation->code->value
                . ' ' . $violation->path,
            new Validator($area)->validate($entity),
        );
    }

    /** @return list<string> */
    private function validateGeometry(string $geoJson, ?BoundingBox $area): array
    {
        $stop = $this->createStop();
        $stop->location = new Location();
        $stop->location->geometry = GeometryFactory::fromGeoJson($geoJson);

        return $this->validate($stop, $area);
    }
}
