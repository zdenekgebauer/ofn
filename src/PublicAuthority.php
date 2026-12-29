<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Required;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Orgán veřejné moci')]
#[Required('identifikátor_ovm')]
class PublicAuthority extends Agent
{
    #[Property('identifikátor_ovm')]
    public ?string $authorityId = null;

    #[Property('ičo', '^[0-9]{8}$')]
    public ?string $companyId = null;
}
