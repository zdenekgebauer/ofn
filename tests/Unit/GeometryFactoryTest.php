<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Tests\Support\UnitTester;
use ZdenekGebauer\Ofn\Geometry\GeometryFactory;
use ZdenekGebauer\Ofn\Geometry\MultiPolygon;
use ZdenekGebauer\Ofn\Geometry\Polygon;

class GeometryFactoryTest extends Unit
{
    private const string HOLE = '[[2,2],[2,3],[3,3],[2,2]]';

    private const string RING = '[[0,0],[9,0],[9,9],[0,0]]';

    protected UnitTester $tester;

    /** @return array<string, array{string}> */
    public static function provideGeometries(): array
    {
        return [
            'altitude' => ['{"type":"Point","coordinates":[18.5,49.5,250.5]}'],
            'line' => ['{"type":"LineString","coordinates":[[1,2],[3,4]]}'],
            'lines' => ['{"type":"MultiLineString","coordinates":[[[1,2],[3,4]],[[5,6],[7,8]]]}'],
            'point' => ['{"type":"Point","coordinates":[18.5,49.5]}'],
            'points' => ['{"type":"MultiPoint","coordinates":[[1,2],[3,4]]}'],
            'polygon' => ['{"type":"Polygon","coordinates":[' . self::RING . ',' . self::HOLE . ']}'],
            'polygons' => ['{"type":"MultiPolygon","coordinates":[[' . self::RING . '],[' . self::HOLE . ']]}'],
        ];
    }

    /** @return array<string, array{string, string}> */
    public static function provideInvalid(): array
    {
        return [
            'collection' => [
                '{"type":"GeometryCollection","geometries":[]}',
                'Unsupported type of GeoJSON geometry: GeometryCollection',
            ],
            'empty polygon' => [
                '{"type":"Polygon","coordinates":[]}',
                'GeoJSON polygon must have an exterior ring',
            ],
            'four numbers' => [
                '{"type":"Point","coordinates":[1,2,3,4]}',
                'GeoJSON position must have two or three numbers',
            ],
            'missing coordinates' => ['{"type":"Point"}', 'GeoJSON coordinates must be an array'],
            'missing type' => ['{"coordinates":[1,2]}', 'Unsupported type of GeoJSON geometry: null'],
            'not JSON' => ['{', 'GeoJSON is not a valid JSON'],
            'not list' => ['{"type":"Point","coordinates":{"a":1}}', 'GeoJSON coordinates must be an array'],
            'not object' => ['"text"', 'GeoJSON must be an object'],
            'one number' => ['{"type":"Point","coordinates":[1]}', 'GeoJSON position must have two or three numbers'],
            'text' => ['{"type":"Point","coordinates":["1","2"]}', 'GeoJSON position must contain only numbers'],
            'wrong depth' => ['{"type":"LineString","coordinates":[1,2]}', 'GeoJSON coordinates must be an array'],
        ];
    }

    #[DataProvider('provideInvalid')]
    public function testInvalid(string $geoJson, string $message): void
    {
        $this->tester->expectThrowable(
            new \InvalidArgumentException($message),
            static function () use ($geoJson): void {
                GeometryFactory::fromGeoJson($geoJson);
            },
        );
    }

    #[DataProvider('provideGeometries')]
    public function testRoundTrip(string $geoJson): void
    {
        $this->tester->assertSame($geoJson, json_encode(GeometryFactory::fromGeoJson($geoJson)->toGeoJson()));
        $decoded = json_decode($geoJson, true);
        $this->tester->assertIsArray($decoded);
        $this->tester->assertSame($geoJson, json_encode(GeometryFactory::fromGeoJson($decoded)->toGeoJson()));
    }

    public function testStructure(): void
    {
        $lake = GeometryFactory::fromGeoJson(
            '{"type":"Polygon","coordinates":[' . self::RING . ',' . self::HOLE . ']}',
        );
        $this->tester->assertInstanceOf(Polygon::class, $lake);
        $this->tester->assertCount(1, $lake->holes);
        $this->tester->assertSame(9.0, $lake->exterior[1]->longitude);
        $this->tester->assertSame(0.0, $lake->exterior[1]->latitude);

        $parts = new MultiPolygon([$lake, $lake]);
        $this->tester->assertCount(2, $parts->toGeoJson()['coordinates']);
    }
}
