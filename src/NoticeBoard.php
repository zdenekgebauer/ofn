<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Context;
use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Required;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Úřední deska')]
#[Context(
    'https://ofn.gov.cz/úřední-desky/2021-07-20/kontexty/úřední-deska.jsonld',
    'https://ofn.gov.cz/úřední-desky/2021-07-20/schémata/úřední-deska.json',
)]
#[Required('iri', 'stránka', 'provozovatel', 'informace')]
class NoticeBoard extends Thing
{
    #[Property('umístění')]
    public ?Location $location = null;

    /** @var list<Notice> */
    #[Property('informace')]
    public array $notices = [];

    #[Property('provozovatel')]
    public ForeignOrganization|Organization|PublicAuthority|null $operator = null;

    #[Property('stránka', iri: true)]
    public ?string $page = null;
}
