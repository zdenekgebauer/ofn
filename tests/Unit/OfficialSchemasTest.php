<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Test\Unit;
use Tests\Support\Official;
use Tests\Support\UnitTester;
use ZdenekGebauer\Ofn\Internal\OfficialSchemas;

class OfficialSchemasTest extends Unit
{
    private const string LOCATION = 'https://ofn.gov.cz/umístění/2020-07-01/schémata/umístění.json';

    protected UnitTester $tester;

    public function testAllErrorsOfObjectAreReported(): void
    {
        $schemas = new OfficialSchemas(__DIR__ . '/../Support/Data/schemas');
        $violations = $schemas->check((object)[
            'iri' => 1,
        ], 'https://example.org/stop.json', '');
        $this->tester->assertSame(
            ['', '/iri'],
            array_map(static fn(Violation $violation): string => $violation->path, $violations),
        );
    }

    public function testGeometryIsCheckedBySubstituteSchema(): void
    {
        $schemas = new OfficialSchemas(Official::DIRECTORY);
        $ring = [[18.0, 49.0], [18.1, 49.0], [18.1, 49.1], [18.0, 49.0]];
        $this->tester->assertSame([], $schemas->check($this->location([$ring]), self::LOCATION, ''));

        $violations = $schemas->check($this->location([array_slice($ring, 0, 3)]), self::LOCATION, '');
        $this->tester->assertNotSame([], $violations);
        $this->tester->assertStringStartsWith('/geometrie', $violations[0]->path);
    }

    /** @param list<list<array{float, float}>> $rings */
    private function location(array $rings): object
    {
        return (object)[
            'typ' => 'Umístění',
            'geometrie' => (object)[
                'type' => 'Polygon',
                'coordinates' => $rings,
            ],
        ];
    }
}
