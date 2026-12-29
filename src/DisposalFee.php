<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Poplatek')]
class DisposalFee extends Thing
{
    /** @var list<Money> */
    #[Property('cena')]
    public array $prices = [];

    /** @var list<string> */
    #[Property('typ_odpadu', '^https\://data\.mvcr\.gov\.cz/zdroj/číselníky/typy-odpadů/položky/.*$', true)]
    public array $wasteTypes = [];
}
