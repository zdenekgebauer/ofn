<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Required;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Osoba')]
#[Required('ičo')]
class Organization extends Agent
{
    #[Property('ičo', '^[0-9]{8}$')]
    public ?string $companyId = null;
}
