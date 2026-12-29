<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Context;
use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Aktualita')]
#[Context(
    'https://ofn.gov.cz/aktuality/2020-07-01/kontexty/aktualita.jsonld',
    'https://ofn.gov.cz/aktuality/2020-07-01/schémata/aktualita.json',
)]
class NewsItem extends Thing
{
    #[Property('informuje_o', iri: true)]
    public ?string $about = null;

    #[Property('oznamovatel')]
    public ?Agent $announcer = null;

    /** @var list<Location> */
    #[Property('geografické_území')]
    public array $areas = [];

    /** @var list<string> */
    #[Property('téma', '^https\://data\.mvcr\.gov\.cz/zdroj/číselníky/témata-událostí/položky/.*$', true)]
    public array $themes = [];
}
