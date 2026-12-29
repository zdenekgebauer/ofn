<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Test\Unit;
use Tests\Support\Documents;
use Tests\Support\UnitTester;
use Tests\Support\Violations;

class EventTest extends Unit
{
    protected UnitTester $tester;

    public function testAllDetails(): void
    {
        $event = $this->createEvent();
        $event->accessibility = new Accessibility();
        $event->accessibility->disabledBuildingLevel = AccessibilityLevel::PARTIALLY_ACCESSIBLE;
        $event->accessibility->mainEntranceSteps = 0;
        $event->accessibility->mainEntranceDoorWidth = new Quantity(80, 'CMT');
        $event->admissions = [new Admission(null, Text::cs('Děti'))];
        $event->admissions[0]->price = new Money(0, 'http://publications.europa.eu/resource/authority/currency/CZK');
        $event->locations = [new Location(null, Text::cs('Hřiště'))];
        $event->organizers = [new Organization(null, Text::cs('Sokol'))];
        $event->suitableForAnimals = false;
        $program = new Event('https://www.mojeobec.cz/akce/1/turnaj', Text::cs('Turnaj'));
        $program->locations = $event->locations;
        $event->subEvents = [$program];

        $this->tester->assertSame(['error missing_required /pořadatel/0/ičo'], Violations::of($event));
        $event->organizers[0]->companyId = '00600709';
        $this->tester->assertSame([], Violations::of($event));

        $document = Documents::generate('událost-podrobná', $event);
        $this->tester->assertFalse($document['vhodné_pro_zvířata'] ?? null);
        $this->tester->assertSame([
            'typ' => 'Bezbariérovost',
            'tělesně_postižení_objekt_přístupnost' => AccessibilityLevel::PARTIALLY_ACCESSIBLE->value,
            'vstup_hlavní_šířka_dveří' => [
                'typ' => 'Množství',
                'hodnota' => 80,
                'jednotka' => 'CMT',
            ],
            'vstup_hlavní_schody' => 0,
        ], $document['bezbariérovost'] ?? null);
        $this->tester->assertSame([
            [
                'typ' => 'Událost',
                'iri' => 'https://www.mojeobec.cz/akce/1/turnaj',
                'název' => [
                    'cs' => 'Turnaj',
                ],
                'umístění' => [[
                    'typ' => 'Umístění',
                    'název' => [
                        'cs' => 'Hřiště',
                    ],
                ]],
            ],
        ], $document['dílčí_událost'] ?? null);
    }

    public function testEventsReferringToEachOther(): void
    {
        $event = $this->createEvent();
        $program = new Event('https://www.mojeobec.cz/akce/1/turnaj', Text::cs('Turnaj'));
        $event->subEvents = [$program];
        $program->parentEvents = [$event];
        $message = 'Object of class ' . Event::class . ' contains itself';
        $this->tester->expectThrowable(
            new \LogicException($message),
            static fn(): string => new JsonLdGenerator()->generate($event),
        );
        $this->tester->expectThrowable(
            new \LogicException($message),
            static fn(): array => new Validator()->validate($event),
        );

        $program->parentEvents = [new Event($event->iri)];
        $this->tester->assertSame([], Violations::of($event));
    }

    public function testReversedDuration(): void
    {
        $event = $this->createEvent();
        $event->duration[0]->interval = new Interval(
            Moment::date(new \DateTimeImmutable('2026-07-20')),
            Moment::date(new \DateTimeImmutable('2026-07-19')),
        );
        $this->tester->assertSame(
            ['error interval_reversed /doba_trvání/0/časový_interval'],
            Violations::of($event),
        );
    }

    public function testStart(): void
    {
        $document = Documents::generate('událost-začátek', $this->createEvent());
        $this->tester->assertSame([
            [
                'typ' => 'Časová specifikace',
                'časový_interval' => [
                    'typ' => 'Časový interval',
                    'začátek' => [
                        'typ' => 'Časový okamžik',
                        'datum_a_čas' => '2026-07-20T18:00:00+02:00',
                    ],
                    'konec' => [
                        'typ' => 'Časový okamžik',
                        'nespecifikovaný' => true,
                    ],
                ],
            ],
        ], $document['doba_trvání'] ?? null);
    }

    private function createEvent(): Event
    {
        $duration = new TimeSpecification();
        $duration->interval = new Interval(
            Moment::dateTime(new \DateTimeImmutable('2026-07-20 18:00', new \DateTimeZone('Europe/Prague'))),
            Moment::unspecified(),
        );
        $event = new Event('https://www.mojeobec.cz/akce/1', Text::cs('Pouť'));
        $event->duration = [$duration];

        return $event;
    }
}
