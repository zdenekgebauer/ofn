<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Tests\Support\Documents;
use Tests\Support\UnitTester;
use Tests\Support\Violations;

class TimeSpecificationTest extends Unit
{
    private const string PERIODS = 'http://publications.europa.eu/resource/authority/timeperiod/';

    protected UnitTester $tester;

    /** @return array<string, array{TimeOfDay, list<string>}> */
    public static function provideTimes(): array
    {
        return [
            'empty' => [TimeOfDay::at(''), ['error missing_required_any ', 'error missing_required_any ']],
            'empty end' => [
                TimeOfDay::between('09:00:00', ''),
                ['error missing_required_any '],
            ],
            'last second' => [TimeOfDay::between('00:00:00', '23:59:59'), []],
            'midnight' => [TimeOfDay::at('24:00:00'), ['error invalid_format /čas']],
            'one digit' => [TimeOfDay::between('9:00:00', '12:00:00'), ['error invalid_format /od']],
            'reversed' => [TimeOfDay::between('22:00:00', '02:00:00'), ['error interval_reversed ']],
            'same' => [TimeOfDay::between('12:00:00', '12:00:00'), []],
            'without seconds' => [
                TimeOfDay::between('09:00', '12:00'),
                ['error invalid_format /od', 'error invalid_format /do'],
            ],
        ];
    }

    public function testSeasonalOpeningHours(): void
    {
        $season = new TimeSpecification();
        $season->periods = array_map(
            static fn(string $month): string => self::PERIODS . $month,
            ['MAY', 'JUN', 'JUL', 'AUG', 'SEP', 'OCT'],
        );
        $hours = new TimeSpecification(null, Text::cs('Letní otevírací doba'));
        $hours->daysOfWeek = [DayOfWeek::SATURDAY];
        $hours->timesOfDay = [TimeOfDay::between('09:00:00', '12:00:00')];
        $hours->validity = [$season];
        $facility = new SportsFacility('https://www.mojeobec.cz/hriste', Text::cs('Hřiště'));
        $facility->openingHours = [$hours];

        $this->tester->assertSame([], Violations::of($facility));
        $document = Documents::generate('sezónní-otevírací-doba', $facility);
        $this->tester->assertSame([
            [
                'typ' => 'Časová specifikace',
                'název' => [
                    'cs' => 'Letní otevírací doba',
                ],
                'den_v_týdnu' => ['https://data.mvcr.gov.cz/zdroj/číselníky/dny-v-týdnu/položky/sobota'],
                'časová_doba' => [[
                    'typ' => 'Časová doba',
                    'od' => '09:00:00',
                    'do' => '12:00:00',
                ]],
                'časová_platnost' => [[
                    'typ' => 'Časová specifikace',
                    'časové_období' => $season->periods,
                ]],
            ],
        ], $document['otevírací_doba'] ?? null);
    }

    /** @param list<string> $expected */
    #[DataProvider('provideTimes')]
    public function testTimeOfDay(TimeOfDay $timeOfDay, array $expected): void
    {
        $hours = new TimeSpecification();
        $hours->timesOfDay = [$timeOfDay];
        $facility = new SportsFacility('https://www.mojeobec.cz/hriste', Text::cs('Hřiště'));
        $facility->openingHours = [$hours];
        $prefix = '/otevírací_doba/0/časová_doba/0';
        $this->tester->assertSame(
            array_map(static fn(string $violation): string => str_replace(
                [' /', 'any ', 'reversed '],
                [' ' . $prefix . '/', 'any ' . $prefix, 'reversed ' . $prefix],
                $violation,
            ), $expected),
            Violations::of($facility),
        );
    }
}
