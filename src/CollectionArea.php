<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Svozová oblast')]
class CollectionArea extends Thing
{
    #[Property('správce')]
    public ?Agent $administrator = null;

    /** @var list<Location> */
    #[Property('vymezení')]
    public array $boundaries = [];
}
