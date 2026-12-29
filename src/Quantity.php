<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Required;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Množství')]
#[Required('hodnota', 'jednotka')]
final readonly class Quantity implements OfnObject
{
    /** @param string $unit UN/CEFACT code, e.g. KGM */
    public function __construct(
        #[Property('hodnota')]
        public float|int $value,
        #[Property('jednotka')]
        public string $unit,
    ) {
    }
}
