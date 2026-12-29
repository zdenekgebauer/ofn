<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Context;
use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Událost')]
#[Context(
    'https://ofn.gov.cz/události/2020-07-01/kontexty/událost.jsonld',
    'https://ofn.gov.cz/události/2020-07-01/schémata/událost.json',
)]
class Event extends Thing
{
    #[Property('bezbariérovost')]
    public ?Accessibility $accessibility = null;

    /** @var list<Admission> */
    #[Property('vstupné')]
    public array $admissions = [];

    /** @var list<Contact> */
    #[Property('kontakt')]
    public array $contacts = [];

    /** @var list<TimeSpecification> */
    #[Property('doba_trvání')]
    public array $duration = [];

    /** @var list<string> */
    #[Property('typ_události', '^https\://data\.mvcr\.gov\.cz/zdroj/číselníky/typy-událostí/položky/.*$', true)]
    public array $eventTypes = [];

    /** @var list<Location> */
    #[Property('umístění')]
    public array $locations = [];

    #[Property('dlouhý_popis')]
    public ?Text $longDescription = null;

    /** @var list<Agent> */
    #[Property('hlavní_sponzor')]
    public array $mainSponsors = [];

    /** @var list<Agent> */
    #[Property('mediální_partner')]
    public array $mediaPartners = [];

    /** @var list<Agent> */
    #[Property('pořadatel')]
    public array $organizers = [];

    /** @var list<Event> */
    #[Property('zaštiťující_událost')]
    public array $parentEvents = [];

    /** @var list<Agent> */
    #[Property('záštita')]
    public array $patrons = [];

    #[Property('registrace')]
    public ?Text $registration = null;

    /** @var list<Agent> */
    #[Property('sponzor')]
    public array $sponsors = [];

    /** @var list<Event> */
    #[Property('dílčí_událost')]
    public array $subEvents = [];

    #[Property('vhodné_pro_zvířata')]
    public ?bool $suitableForAnimals = null;

    #[Property('vhodné_pro_děti')]
    public ?bool $suitableForChildren = null;

    /** @var list<string> */
    #[Property('téma', '^https\://data\.mvcr\.gov\.cz/zdroj/číselníky/témata-událostí/položky/.*$', true)]
    public array $themes = [];
}
