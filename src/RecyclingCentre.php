<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Context;
use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Sběrný dvůr')]
#[Context(
    'https://ofn.gov.cz/sběrné-dvory/2022-04-19/kontexty/sběrné-dvory.jsonld',
    'https://ofn.gov.cz/sběrné-dvory/2022-04-19/schémata/sběrný-dvůr.json',
)]
class RecyclingCentre extends Thing
{
    #[Property('kontakt')]
    public ?Contact $contact = null;

    /** @var list<WasteContainer> */
    #[Property('kontejner')]
    public array $containers = [];

    #[Property('umístění')]
    public ?Location $location = null;

    /** @var list<TimeSpecification> */
    #[Property('otevírací_doba')]
    public array $openingHours = [];

    #[Property('provozovatel')]
    public ?Agent $operator = null;

    #[Property('podmínky_užití')]
    public ?Text $usageConditions = null;
}
