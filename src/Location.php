<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\RequiredAny;
use ZdenekGebauer\Ofn\Attribute\Type;
use ZdenekGebauer\Ofn\Geometry\Geometry;

#[Type('Umístění')]
#[RequiredAny('iri', 'geometrie', 'název', 'adresa')]
class Location extends Thing
{
    #[Property('adresa')]
    public ?Address $address = null;

    #[Property('budova')]
    public ?Text $building = null;

    #[Property('patro')]
    public ?Text $floor = null;

    #[Property('zahraniční_adresa_text')]
    public ?Text $foreignAddress = null;

    #[Property('geometrie')]
    public ?Geometry $geometry = null;

    #[Property('místnost')]
    public ?Text $room = null;
}
