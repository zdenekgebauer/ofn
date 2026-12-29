<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Kontakt')]
class Contact extends Thing
{
    #[Property('idds')]
    public ?string $dataBoxId = null;

    #[Property('email', '^mailto:[^ ]+@[^ ]+', true)]
    public ?string $email = null;

    #[Property('facebook')]
    public ?string $facebook = null;

    #[Property('instagram')]
    public ?string $instagram = null;

    #[Property('druh')]
    public ?Text $kind = null;

    #[Property('umístění')]
    public ?Location $location = null;

    #[Property('mobil', '^tel:[^ ]+', true)]
    public ?string $mobile = null;

    #[Property('telefon', '^tel:[^ ]+', true)]
    public ?string $phone = null;

    #[Property('twitter')]
    public ?string $twitter = null;

    #[Property('url', iri: true)]
    public ?string $url = null;
}
