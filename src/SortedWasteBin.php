<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Context;
use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Nádoba na tříděný odpad')]
#[Context(
    'https://ofn.gov.cz/nádoby-na-tříděný-odpad/2022-04-19/kontexty/nádoby-na-tříděný-odpad.jsonld',
    'https://ofn.gov.cz/nádoby-na-tříděný-odpad/2022-04-19/schémata/nádoba-na-tříděný-odpad.json',
)]
class SortedWasteBin extends Thing
{
    #[Property('správce')]
    public ?Agent $administrator = null;

    #[Property('typ_nádoby')]
    public ?string $binType = null;

    /** @var list<CollectionArea> */
    #[Property('svozová_oblast')]
    public array $collectionAreas = [];

    /** @var list<TimeSpecification> */
    #[Property('časy_vývozu')]
    public array $collectionTimes = [];

    #[Property('nejbližší_vývoz')]
    public ?Moment $nextCollection = null;

    /** @var list<BinSite> */
    #[Property('stanoviště_pro_nádoby')]
    public array $sites = [];

    #[Property('objem')]
    public ?Quantity $volume = null;

    /** @var list<SortedWasteType> */
    #[Property('typ_tříděného_odpadu')]
    public array $wasteTypes = [];
}
