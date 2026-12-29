<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Context;
use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Sportoviště')]
#[Context(
    'https://ofn.gov.cz/sportoviště/2020-07-01/kontexty/sportoviště.jsonld',
    'https://ofn.gov.cz/sportoviště/2020-07-01/schémata/sportoviště.json',
)]
class SportsFacility extends Thing
{
    #[Property('bezbariérovost')]
    public ?Accessibility $accessibility = null;

    /** @var list<Service> */
    #[Property('doplňková_služba')]
    public array $additionalServices = [];

    /** @var list<Admission> */
    #[Property('vstupné')]
    public array $admissions = [];

    /** @var list<Contact> */
    #[Property('kontakt')]
    public array $contacts = [];

    /** @var list<string> */
    #[Property('typ_sportoviště', '^https\://data\.mvcr\.gov\.cz/zdroj/číselníky/typy-sportovišť/položky/.*$', true)]
    public array $facilityTypes = [];

    #[Property('umístění')]
    public ?Location $location = null;

    /** @var list<TimeSpecification> */
    #[Property('otevírací_doba')]
    public array $openingHours = [];

    #[Property('provozní_řád')]
    public ?Text $operatingRules = null;

    #[Property('provozovatel')]
    public ?Agent $operator = null;

    /** @var list<Agent> */
    #[Property('vlastník')]
    public array $owners = [];

    /** @var list<string> */
    #[Property('sport', '^https\://data\.mvcr\.gov\.cz/zdroj/číselníky/sporty/položky/.*$', true)]
    public array $sports = [];

    #[Property('podmínky_užívání')]
    public ?Text $usageConditions = null;
}
