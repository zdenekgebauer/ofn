<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Test\Unit;
use Tests\Support\Documents;
use Tests\Support\UnitTester;
use Tests\Support\Violations;
use ZdenekGebauer\Ofn\Geometry\GeometryFactory;

/**
 * News, sports facilities and tourist destinations
 */
class PublicationsTest extends Unit
{
    protected UnitTester $tester;

    public function testNewsItem(): void
    {
        $attachment = new DigitalObject('https://www.mojeobec.cz/soubor/1', Text::cs('Leták'));
        $attachment->url = 'https://www.mojeobec.cz/soubor/1.pdf';
        $attachment->mediaType = 'http://www.iana.org/assignments/media-types/application/pdf';
        $attachment->termsOfUse = new TermsOfUse();
        $attachment->termsOfUse->containsPersonalData = false;
        $news = new NewsItem('https://www.mojeobec.cz/aktuality/1', Text::cs('Odstávka vody'));
        $news->attachments = [$attachment];
        $news->created = Moment::date(new \DateTimeImmutable('2026-07-20'));

        $this->tester->assertSame([], Violations::of($news));
        $document = Documents::generate('aktualita-s-přílohou', $news);
        $this->tester->assertSame(
            'https://ofn.gov.cz/aktuality/2020-07-01/kontexty/aktualita.jsonld',
            $document['@context'] ?? null,
        );
        $this->tester->assertSame('Aktualita', $document['typ'] ?? null);

        $news->themes = ['voda'];
        $news->about = '/akce/1';
        $this->tester->assertSame(
            ['error invalid_iri /informuje_o', 'error invalid_format /téma/0'],
            Violations::of($news),
        );
    }

    public function testSportsFacility(): void
    {
        $facility = new SportsFacility('https://www.mojeobec.cz/hriste', Text::cs('Hřiště'));
        $facility->facilityTypes = ['https://data.mvcr.gov.cz/zdroj/číselníky/typy-sportovišť/položky/hřiště'];
        $document = Documents::generate('hřiště', $facility);
        $this->tester->assertSame([], Violations::of($facility));
        $this->tester->assertSame($facility->facilityTypes, $document['typ_sportoviště'] ?? null);
        $this->tester->assertArrayNotHasKey('popis', $document);
        $this->tester->assertArrayNotHasKey('otevírací_doba', $document);
    }

    public function testTouristDestinationWithIrregularArea(): void
    {
        $geometry = [
            'type' => 'MultiPolygon',
            'coordinates' => [
                [
                    [[18.0, 49.6], [18.03, 49.61], [18.05, 49.6], [18.04, 49.65], [18.01, 49.64], [18.0, 49.6]],
                    [[18.02, 49.62], [18.02, 49.63], [18.03, 49.63], [18.02, 49.62]],
                ],
                [[[18.1, 49.6], [18.12, 49.61], [18.11, 49.63], [18.1, 49.6]]],
            ],
        ];
        $destination = new TouristDestination('https://www.mojeobec.cz/rybníky', Text::cs('Rybníky'));
        $destination->location = new Location();
        $destination->location->geometry = GeometryFactory::fromGeoJson($geometry);
        $destination->publiclyAccessible = true;

        $this->tester->assertSame([], Violations::of($destination));
        $document = Documents::generate('turistický-cíl-s-plochou', $destination);
        $this->tester->assertEquals([
            'typ' => 'Umístění',
            'geometrie' => $geometry,
        ], $document['umístění'] ?? null);
    }
}
