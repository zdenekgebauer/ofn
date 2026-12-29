<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;

/**
 * Person or organization
 */
abstract class Agent extends Thing
{
    /** @var list<Location> */
    #[Property('umístění')]
    public array $locations = [];

    #[Property('dič')]
    public ?string $vatId = null;
}
