<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Test\Unit;
use Tests\Support\Entity\Stop;
use Tests\Support\UnitTester;
use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Geometry\Point;
use ZdenekGebauer\Ofn\Geometry\Position;

class JsonLdGeneratorTest extends Unit
{
    protected UnitTester $tester;
    private JsonLdGenerator $generator;

    public function testAllKindsOfValues(): void
    {
        $prague = new \DateTimeZone('Europe/Prague');
        $stop = new Stop('https://www.mojeobec.cz/urad', new Text([
            'cs' => 'Úřední deska',
            'en' => 'Board',
        ]));
        $stop->condition = Severity::ERROR;
        $stop->created = Moment::date(new \DateTimeImmutable('2026-01-20 15:00', $prague));
        $stop->distance = new Quantity(1.5, 'KMT');
        $stop->fare = new Money(20, 'http://publications.europa.eu/resource/authority/currency/CZK');
        $stop->hasShelter = false;
        $stop->location = new Location();
        $stop->location->geometry = new Point(new Position(longitude: 18.25, latitude: 49.69));
        $stop->operation = new Interval(
            Moment::dateTime(new \DateTimeImmutable('2026-07-20 18:00', $prague)),
            Moment::unspecified(),
        );
        $stop->price = 0;
        $stop->updated = Moment::dateTime(new \DateTimeImmutable('2026-12-20 18:00', $prague));
        $stop->urls = ['https://a.cz/', '', 'https://b.cz/'];

        $expected = '{"@context":"https://example.org/zastávka.jsonld","typ":"Zastávka",'
            . '"vytvořeno":{"typ":"Časový okamžik","datum":"2026-01-20"},'
            . '"aktualizováno":{"typ":"Časový okamžik","datum_a_čas":"2026-12-20T18:00:00+01:00"},'
            . '"iri":"https://www.mojeobec.cz/urad","název":{"cs":"Úřední deska","en":"Board"},'
            . '"stav":"error","vzdálenost":{"typ":"Množství","hodnota":1.5,"jednotka":"KMT"},'
            . '"jízdné":{"typ":"Částka","výše":20,'
            . '"měna":"http://publications.europa.eu/resource/authority/currency/CZK"},"s_přístřeškem":false,'
            . '"linky":[],"umístění":{"typ":"Umístění",'
            . '"geometrie":{"type":"Point","coordinates":[18.25,49.69]}},'
            . '"provoz":{"typ":"Časový interval",'
            . '"začátek":{"typ":"Časový okamžik","datum_a_čas":"2026-07-20T18:00:00+02:00"},'
            . '"konec":{"typ":"Časový okamžik","nespecifikovaný":true}},'
            . '"poplatek":0,"stránky":["https://a.cz/","https://b.cz/"]}';
        $this->tester->assertSame($expected, $this->generator->generate($stop));
    }

    public function testEmptyValuesAreOmitted(): void
    {
        $stop = new Stop('', new Text([
            'cs' => 'Náves',
            'en' => '',
        ]));
        $stop->description = Text::cs('');
        $this->tester->assertSame(
            '{"@context":"https://example.org/zastávka.jsonld","typ":"Zastávka","název":{"cs":"Náves"},"linky":[]}',
            $this->generator->generate($stop),
        );
    }

    public function testEntityIsNotChanged(): void
    {
        $stop = new Stop();
        $stop->lines = [Text::cs(''), Text::cs('<b>7</b>')];
        $copy = clone $stop;
        $this->tester->assertStringContainsString('"linky":[{"cs":"<b>7</b>"}]', $this->generator->generate($stop));
        $this->tester->assertEquals($copy, $stop);
    }

    public function testFailureInTheMiddleOfList(): void
    {
        $parts = [];
        $this->tester->expectThrowable(\JsonException::class, function () use (&$parts): void {
            foreach ($this->generator->streamList([new Stop('a:a'), new Stop("a:\xFF"), new Stop('a:b')]) as $part) {
                $parts[] = $part;
            }
        });
        $this->tester->assertCount(1, $parts);
    }

    public function testInvalidEncoding(): void
    {
        $this->tester->expectThrowable(\JsonException::class, function (): void {
            $this->generator->generate(new Stop(null, Text::cs("\xFF")));
        });
    }

    public function testList(): void
    {
        $this->tester->assertSame('[]', $this->generator->generateList([]));

        $list = $this->generator->generateList([new Stop('a:1'), new Stop('a:2')]);
        $parts = iterator_to_array($this->generator->streamList([new Stop('a:1'), new Stop('a:2')]), false);
        $this->tester->assertSame($list, implode('', $parts));
        $first = $this->generator->generate(new Stop('a:1'));
        $second = $this->generator->generate(new Stop('a:2'));
        $this->tester->assertSame(
            '[' . $first . ',
' . $second . ']',
            $list,
        );
    }

    public function testRootWithoutContext(): void
    {
        $this->tester->expectThrowable(
            new \LogicException('Class ' . Location::class . ' cannot be a root, it has no context'),
            function (): void {
                $this->generator->generate(new Location());
            },
        );
    }

    public function testStreamKeepsMemoryConstant(): void
    {
        $small = $this->peakMemory(1000);
        $this->tester->assertLessThan(200_000, $this->peakMemory(100_000) - $small);
    }

    public function testTextIsAlwaysObject(): void
    {
        $this->tester->assertStringContainsString(
            '"název":{"0":"Náves"}',
            $this->generator->generate(new Stop(null, new Text(['Náves']))),
        );
    }

    public function testUnsupportedValue(): void
    {
        $entity = new class() extends Stop {
            #[Property('datum')]
            public ?\DateTimeImmutable $date = null;
        };
        $entity->date = new \DateTimeImmutable();
        $this->tester->expectThrowable(
            new \LogicException('Unsupported type of value: DateTimeImmutable'),
            function () use ($entity): void {
                $this->generator->generate($entity);
            },
        );
    }

    protected function _before(): void
    {
        $this->generator = new JsonLdGenerator();
    }

    private function peakMemory(int $count): int
    {
        $entities = (static function () use ($count): \Generator {
            for ($i = 0; $i < $count; $i++) {
                yield new Stop('https://example.org/' . $i, Text::cs('Zastávka ' . $i));
            }
        })();
        memory_reset_peak_usage();
        $start = memory_get_usage();
        $hash = hash_init('crc32b');
        foreach ($this->generator->streamList($entities) as $part) {
            hash_update($hash, $part);
        }

        return memory_get_peak_usage() - $start;
    }
}
