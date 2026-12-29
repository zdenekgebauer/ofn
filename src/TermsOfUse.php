<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Podmínky užití')]
class TermsOfUse implements OfnObject
{
    #[Property('obsahuje_více_autorských_děl')]
    public ?bool $containsMultipleWorks = null;

    #[Property('obsahuje_osobní_údaje')]
    public ?bool $containsPersonalData = null;

    #[Property('obsahuje_autorské_dílo')]
    public ?bool $containsWork = null;

    #[Property('originální_databáze')]
    public ?bool $originalDatabase = null;

    #[Property('licence_originální_databáze', iri: true)]
    public ?string $originalDatabaseLicense = null;

    #[Property('ochrana_zvláštními_právy_pořizovatele_databáze')]
    public ?bool $protectedDatabase = null;

    #[Property('licence_databáze_chráněné_zvláštními_právy_pořizovatele_databáze', iri: true)]
    public ?string $protectedDatabaseLicense = null;

    #[Property('licence_autorského_díla', iri: true)]
    public ?string $workLicense = null;
}
