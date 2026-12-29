<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Required;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Člověk')]
#[Required('jméno', 'příjmení')]
class Person extends Agent
{
    #[Property('jméno')]
    public ?Text $firstName = null;

    #[Property('text')]
    public ?Text $fullName = null;

    #[Property('pohlaví', '^https\://data\.mvcr\.gov\.cz/zdroj/číselníky/pohlaví/položky/.*$', true)]
    public ?string $gender = null;

    #[Property('příjmení')]
    public ?Text $lastName = null;

    #[Property('tituly_za')]
    public ?Text $titlesAfter = null;

    #[Property('tituly_před')]
    public ?Text $titlesBefore = null;
}
