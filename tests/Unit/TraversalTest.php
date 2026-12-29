<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Test\Unit;
use Tests\Support\Entity\Stop;
use Tests\Support\UnitTester;
use ZdenekGebauer\Ofn\Internal\MetadataReader;
use ZdenekGebauer\Ofn\Internal\Traversal;
use ZdenekGebauer\Ofn\Internal\Visit;

class TraversalTest extends Unit
{
    protected UnitTester $tester;

    public function testListIsReplacedByItsItems(): void
    {
        $stop = new Stop('https://a.cz/');
        $stop->urls = ['https://a.cz/1', 'https://a.cz/2'];
        $visits = iterator_to_array(new Traversal(new MetadataReader())->walk($stop, ''), false);
        $this->tester->assertSame(
            ['', '/iri', '/stránky/0', '/stránky/1'],
            array_map(static fn(Visit $visit): string => $visit->path, $visits),
        );
    }
}
