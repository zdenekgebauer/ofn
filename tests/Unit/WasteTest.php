<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Test\Unit;
use Tests\Support\Documents;
use Tests\Support\Official;
use Tests\Support\UnitTester;
use Tests\Support\Violations;
use ZdenekGebauer\Ofn\Geometry\GeometryFactory;
use ZdenekGebauer\Ofn\Internal\OfficialSchemas;

/**
 * Bins for sorted waste and recycling centres
 */
class WasteTest extends Unit
{
    protected UnitTester $tester;

    public function testBinOnSite(): void
    {
        $site = new BinSite(null, Text::cs('Pod kostelem'));
        $site->location = new Location('https://www.mojeobec.cz/místa/kostel');
        $area = new CollectionArea(null, Text::cs('Dolní konec'));
        $area->boundaries = [new Location()];
        $area->boundaries[0]->geometry = GeometryFactory::fromGeoJson(
            '{"type":"Polygon","coordinates":'
                . '[[[18.01,49.69],[18.02,49.68],[18.03,49.7],[18.015,49.695],[18.01,49.69]]]}',
        );
        $bin = $this->createBin();
        $bin->sites = [$site];
        $bin->collectionAreas = [$area];

        $this->tester->assertSame([], Violations::of($bin));
        $document = Documents::generate('nádoba-na-stanovišti', $bin);
        $this->tester->assertSame(
            ['https://data.mvcr.gov.cz/zdroj/číselníky/typy-tříděného-odpadu/položky/plast'],
            $document['typ_tříděného_odpadu'] ?? null,
        );
        $this->tester->assertSame([
            [
                'typ' => 'Stanoviště pro nádoby na tříděný odpad',
                'název' => [
                    'cs' => 'Pod kostelem',
                ],
                'umístění' => [
                    'typ' => 'Umístění',
                    'iri' => 'https://www.mojeobec.cz/místa/kostel',
                ],
            ],
        ], $document['stanoviště_pro_nádoby'] ?? null);
    }

    public function testRecyclingCentre(): void
    {
        $fee = new DisposalFee(null, Text::cs('Za kus'));
        $fee->prices = [new Money(50, 'http://publications.europa.eu/resource/authority/currency/CZK')];
        $container = new WasteContainer(null, Text::cs('Pneumatiky'));
        $container->wasteTypes = ['https://data.mvcr.gov.cz/zdroj/číselníky/typy-odpadů/položky/pneumatiky'];
        $container->limit = new Quantity(4, 'C62');
        $container->fees = [$fee];
        $centre = new RecyclingCentre('https://www.mojeobec.cz/sběrný-dvůr', Text::cs('Sběrný dvůr'));
        $centre->containers = [$container];
        $centre->contact = new Contact();
        $centre->contact->mobile = 'tel:+420556000000';

        $this->tester->assertSame([], Violations::of($centre));
        Documents::generate('sběrný-dvůr', $centre);

        $container->wasteTypes = ['pneumatiky'];
        $this->tester->assertSame(['error invalid_format /kontejner/0/typ_odpadu/0'], Violations::of($centre));
    }

    public function testWrongItemOfList(): void
    {
        $wrong = $this->createBin();
        $wrong->administrator = new Organization();
        $document = new JsonLdGenerator()->generateList([$this->createBin(), $wrong]);
        $violations = new SchemaValidator(Official::DIRECTORY)->validate($document, SortedWasteBin::class);
        $this->tester->assertCount(1, $violations);
        $this->tester->assertSame('/1/správce', $violations[0]->path);

        $official = 'https://ofn.gov.cz/nádoby-na-tříděný-odpad/2022-04-19/schémata/nádoby-na-tříděný-odpad.json';
        $schemas = new OfficialSchemas(Official::DIRECTORY);
        $this->tester->assertSame([], $schemas->check(json_decode($document), $official, ''));
    }

    private function createBin(): SortedWasteBin
    {
        $bin = new SortedWasteBin('https://www.mojeobec.cz/nádoby/1', Text::cs('Nádoba na plast'));
        $bin->nextCollection = Moment::date(new \DateTimeImmutable('2026-07-20'));
        $bin->volume = new Quantity(1100, 'LTR');
        $bin->wasteTypes = [SortedWasteType::PLASTIC];

        return $bin;
    }
}
