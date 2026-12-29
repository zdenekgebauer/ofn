<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Vstupné')]
class Admission extends Thing
{
    #[Property('podmínka')]
    public ?Text $condition = null;

    #[Property('cena')]
    public ?Money $price = null;

    /** @var list<TimeSpecification> */
    #[Property('platnost')]
    public array $validity = [];
}
