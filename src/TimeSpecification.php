<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Časová specifikace')]
class TimeSpecification extends Thing
{
    /** @var list<DayOfWeek> */
    #[Property('den_v_týdnu')]
    public array $daysOfWeek = [];

    /** @var list<TimeSpecification> */
    #[Property('výjimka')]
    public array $exceptions = [];

    /** @var list<string> */
    #[Property('frekvence', '^http\://publications\.europa\.eu/resource/authority/frequency/.*$', true)]
    public array $frequencies = [];

    #[Property('časový_interval')]
    public ?Interval $interval = null;

    #[Property('časový_okamžik')]
    public ?Moment $moment = null;

    /** @var list<string> */
    #[Property(
        'jiná_časová_specifikace',
        '^https\://data\.mvcr\.gov\.cz/zdroj/číselníky/jiná-časová-specifikace/položky/.*$',
        true,
    )]
    public array $otherSpecifications = [];

    /** @var list<string> */
    #[Property('časové_období', '^http\://publications\.europa\.eu/resource/authority/timeperiod/.*$', true)]
    public array $periods = [];

    #[Property('počet_opakování')]
    public ?int $repeatCount = null;

    /** @var list<SpecificFrequency> */
    #[Property('specifická_frekvence')]
    public array $specificFrequencies = [];

    /** @var list<TimeOfDay> */
    #[Property('časová_doba')]
    public array $timesOfDay = [];

    /** @var list<TimeSpecification> */
    #[Property('časová_platnost')]
    public array $validity = [];
}
