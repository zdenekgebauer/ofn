<?php

declare(strict_types=1);

namespace Tests\Support\Entity;

use ZdenekGebauer\Ofn\Attribute\Context;
use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Required;
use ZdenekGebauer\Ofn\Attribute\Type;
use ZdenekGebauer\Ofn\Interval;
use ZdenekGebauer\Ofn\Location;
use ZdenekGebauer\Ofn\Money;
use ZdenekGebauer\Ofn\Quantity;
use ZdenekGebauer\Ofn\Severity;
use ZdenekGebauer\Ofn\Text;
use ZdenekGebauer\Ofn\Thing;

#[Type('Zastávka')]
#[Context('https://example.org/zastávka.jsonld')]
#[Required('linky')]
class Stop extends Thing
{
    #[Property('stav')]
    public ?Severity $condition = null;

    #[Property('vzdálenost')]
    public ?Quantity $distance = null;

    #[Property('jízdné')]
    public ?Money $fare = null;

    #[Property('s_přístřeškem')]
    public ?bool $hasShelter = null;

    /** @var list<Text> */
    #[Property('linky')]
    public array $lines = [];

    #[Property('umístění')]
    public ?Location $location = null;

    #[Property('provoz')]
    public ?Interval $operation = null;

    #[Property('poplatek')]
    public float|int|null $price = null;

    /** @var list<string> */
    #[Property('stránky', iri: true)]
    public array $urls = [];

    public string $withoutAttribute = 'ignored';
}
