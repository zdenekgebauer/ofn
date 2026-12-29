<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Context;
use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Turistický cíl')]
#[Context(
    'https://ofn.gov.cz/turistické-cíle/2020-07-01/kontexty/turistický-cíl.jsonld',
    'https://ofn.gov.cz/turistické-cíle/2020-07-01/schémata/turistický-cíl.json',
)]
class TouristDestination extends Thing
{
    #[Property('bezbariérovost')]
    public ?Accessibility $accessibility = null;

    /** @var list<Admission> */
    #[Property('vstupné')]
    public array $admissions = [];

    #[Property('kapacita')]
    public ?Quantity $capacity = null;

    /** @var list<Contact> */
    #[Property('kontakt')]
    public array $contacts = [];

    #[Property(
        'typ_turistického_cíle',
        '^https\://data\.mvcr\.gov\.cz/zdroj/číselníky/typy-turistických-cílů/položky/.*$',
        true,
    )]
    public ?string $destinationType = null;

    /** @var list<string> */
    #[Property('jazyk', '^http\://publications\.europa\.eu/resource/authority/language/.*$', true)]
    public array $languages = [];

    #[Property('umístění')]
    public ?Location $location = null;

    /** @var list<TimeSpecification> */
    #[Property('otevírací_doba')]
    public array $openingHours = [];

    #[Property('provozovatel')]
    public ?Agent $operator = null;

    /** @var list<Agent> */
    #[Property('vlastník')]
    public array $owners = [];

    #[Property('veřejná_přístupnost')]
    public ?bool $publiclyAccessible = null;

    #[Property('kouření_povoleno')]
    public ?bool $smokingAllowed = null;
}
