<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;

abstract class Thing implements OfnObject
{
    /** @var list<DigitalObject> */
    #[Property('příloha')]
    public array $attachments = [];

    #[Property('vytvořeno')]
    public ?Moment $created = null;

    #[Property('popis')]
    public ?Text $description = null;

    #[Property('zneplatněno')]
    public ?Moment $invalidated = null;

    #[Property('relevantní_do')]
    public ?Moment $relevantUntil = null;

    #[Property('aktualizováno')]
    public ?Moment $updated = null;

    public function __construct(
        #[Property('iri', iri: true)]
        public ?string $iri = null,
        #[Property('název')]
        public ?Text $name = null,
    ) {
    }
}
