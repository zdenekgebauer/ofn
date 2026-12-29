<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Digitální objekt')]
class DigitalObject extends Thing
{
    /** @var list<Person> */
    #[Property('autor_díla')]
    public array $authors = [];

    /** @var list<Agent> */
    #[Property('kurátor')]
    public array $curators = [];

    /** @var list<Person> */
    #[Property('autor_originální_databáze')]
    public array $databaseAuthors = [];

    /** @var list<Agent> */
    #[Property('pořizovatel_databáze')]
    public array $databaseMakers = [];

    /** @var list<Agent> */
    #[Property('vykonavatel_originální_databáze')]
    public array $databaseRightsHolders = [];

    #[Property('typ_média', '^http\://www\.iana\.org/assignments/media-types/.*$', true)]
    public ?string $mediaType = null;

    /** @var list<Agent> */
    #[Property('správce_osobních_údajů')]
    public array $personalDataControllers = [];

    /** @var list<Agent> */
    #[Property('zpracovatel_osobních_údajů')]
    public array $personalDataProcessors = [];

    /** @var list<Agent> */
    #[Property('poskytovatel')]
    public array $providers = [];

    #[Property('podmínky_užití')]
    public ?TermsOfUse $termsOfUse = null;

    #[Property('url', iri: true)]
    public ?string $url = null;

    /** @var list<Agent> */
    #[Property('vykonavatel_autorské_dílo')]
    public array $workRightsHolders = [];
}
