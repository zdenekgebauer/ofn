<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Specifická frekvence')]
final readonly class SpecificFrequency implements OfnObject
{
    public function __construct(
        #[Property('minuta')]
        public ?int $minute = null,
        #[Property('hodina')]
        public ?int $hour = null,
        #[Property('den_v_měsíci')]
        public ?int $dayOfMonth = null,
        #[Property('týden_v_měsíci')]
        public ?int $weekOfMonth = null,
        #[Property('týden_v_roce')]
        public ?int $weekOfYear = null,
        #[Property('rok_v_desetiletí')]
        public ?int $yearOfDecade = null,
        #[Property('rok_ve_století')]
        public ?int $yearOfCentury = null,
    ) {
    }
}
