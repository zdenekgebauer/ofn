<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Stanoviště pro nádoby na tříděný odpad')]
class BinSite extends Thing
{
    #[Property('správce')]
    public ?Agent $administrator = null;

    #[Property('počet_nádob')]
    public ?Quantity $binCount = null;

    #[Property('umístění')]
    public ?Location $location = null;

    /** @var list<TimeSpecification> */
    #[Property('otevírací_doba')]
    public array $openingHours = [];

    #[Property('veřejná_přístupnost')]
    public ?bool $publiclyAccessible = null;
}
