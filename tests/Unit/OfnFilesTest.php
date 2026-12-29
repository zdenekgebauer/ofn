<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Tests\Support\UnitTester;
use ZdenekGebauer\Ofn\Internal\OfnFiles;

class OfnFilesTest extends Unit
{
    protected UnitTester $tester;

    /** @return list<array{string}> */
    public static function provideInvalidUrls(): array
    {
        return [
            ['https://ofn.gov.cz/../a.json'],
            ['https://ofn.gov.cz/%2E%2E/a.json'],
            ['https://ofn.gov.cz/a%5Cb.json'],
            ['https://ofn.gov.cz'],
            ['/věc.json'],
        ];
    }

    public function testEncode(): void
    {
        $this->tester->assertSame('https://ofn.gov.cz/v%C4%9Bc#/a', OfnFiles::encode('https://ofn.gov.cz/věc#/a'));
        $this->tester->assertSame('%C3%80', OfnFiles::encode('À'));
    }

    #[DataProvider('provideInvalidUrls')]
    public function testInvalidUrl(string $url): void
    {
        $this->tester->expectThrowable(
            new \InvalidArgumentException('Unexpected address of an official file: ' . $url),
            static function () use ($url): void {
                OfnFiles::relativePath($url);
            },
        );
    }

    public function testRelativePath(): void
    {
        $path = 'ofn.gov.cz/věc/a.json';
        $this->tester->assertSame($path, OfnFiles::relativePath('https://ofn.gov.cz/v%C4%9Bc/a.json'));
        $this->tester->assertSame($path, OfnFiles::relativePath('https://ofn.gov.cz/věc/a.json'));
        $this->tester->assertSame('ofn.gov.cz/a.json', OfnFiles::relativePath('https://ofn.gov.cz/a.json'));
    }

    public function testSubstitute(): void
    {
        $this->tester->assertSame('https://a.cz/věc', OfnFiles::substitute('https://a.cz/v%C4%9Bc#/b'));
        $this->tester->assertSame(
            'https://geojson.org/schema/GeoJSON.json',
            OfnFiles::substitute(
                'https://raw.githubusercontent.com/ropensci/geojsonlint/master/inst/schema/geojson.json#',
            ),
        );
    }
}
