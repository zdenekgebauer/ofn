<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Required;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Digitální objekt', 'Informace na úřední desce')]
#[Required('iri', 'název', 'vyvěšení', 'relevantní_do')]
class Notice extends DigitalObject
{
    /** @var list<Agenda> */
    #[Property('agenda')]
    public array $agendas = [];

    #[Property('schválení')]
    public ?Moment $approved = null;

    /** @var list<DigitalObject> */
    #[Property('dokument')]
    public array $documents = [];

    #[Property('spisová_značka')]
    public ?string $fileNumber = null;

    /** @var list<Location> */
    #[Property('umístění')]
    public array $locations = [];

    #[Property('vyvěšení')]
    public ?Moment $posted = null;

    #[Property('číslo_jednací')]
    public ?string $referenceNumber = null;

    #[Property('revize')]
    public ?string $revision = null;

    /** @var list<Agent> */
    #[Property('subjekt')]
    public array $subjects = [];
}
