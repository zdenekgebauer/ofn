<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Required;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Zahraniční osoba')]
#[Required('název', 'stát_registrace')]
class ForeignOrganization extends Agent
{
    #[Property('stát_registrace', '^http\://publications\.europa\.eu/resource/authority/country/.*$', true)]
    public ?string $country = null;
}
