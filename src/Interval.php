<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Required;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Časový interval')]
#[Required('začátek', 'konec')]
final readonly class Interval implements OfnObject
{
    public function __construct(
        #[Property('začátek')]
        public Moment $start,
        #[Property('konec')]
        public Moment $end,
    ) {
    }
}
