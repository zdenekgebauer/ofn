<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Kontejner')]
class WasteContainer extends Thing
{
    /** @var list<DisposalFee> */
    #[Property('poplatek')]
    public array $fees = [];

    #[Property('omezení')]
    public ?Quantity $limit = null;

    /** @var list<string> */
    #[Property('typ_odpadu', '^https\://data\.mvcr\.gov\.cz/zdroj/číselníky/typy-odpadů/položky/.*$', true)]
    public array $wasteTypes = [];
}
