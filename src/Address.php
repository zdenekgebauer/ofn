<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Adresa')]
class Address implements OfnObject
{
    #[Property('adresní_místo', '^https\://linked\.cuzk\.cz/resource/ruian/adresni-misto/[0-9]+$', true)]
    public ?string $addressPlace = null;

    #[Property('kód_adresního_místa', '[0-9]+')]
    public ?string $addressPlaceCode = null;

    #[Property('katastrální_území', '^https\://linked\.cuzk\.cz/resource/ruian/katastralni-uzemi/[0-9]+$', true)]
    public ?string $cadastralArea = null;

    #[Property('název_katastrálního_území')]
    public ?Text $cadastralAreaName = null;

    #[Property('momc', '^https\://linked\.cuzk\.cz/resource/ruian/momc/[0-9]+$', true)]
    public ?string $cityDistrict = null;

    #[Property('název_momc')]
    public ?Text $cityDistrictName = null;

    #[Property('okres', '^https\://linked\.cuzk\.cz/resource/ruian/okres/[0-9]+$', true)]
    public ?string $district = null;

    #[Property('název_okresu')]
    public ?Text $districtName = null;

    #[Property('číslo_domovní')]
    public ?int $houseNumber = null;

    #[Property('typ_čísla_domovního', '^(?:č\.p\.|č\.ev\.)$')]
    public ?string $houseNumberType = null;

    #[Property('obec', '^https\://linked\.cuzk\.cz/resource/ruian/obec/[0-9]+$', true)]
    public ?string $municipality = null;

    #[Property('název_obce')]
    public ?Text $municipalityName = null;

    #[Property('část_obce', '^https\://linked\.cuzk\.cz/resource/ruian/cast-obce/[0-9]+$', true)]
    public ?string $municipalityPart = null;

    #[Property('název_části_obce')]
    public ?Text $municipalityPartName = null;

    #[Property('číslo_orientační')]
    public ?int $orientationNumber = null;

    #[Property('znak_čísla_orientačního')]
    public ?string $orientationNumberLetter = null;

    #[Property('psč')]
    public ?string $postalCode = null;

    #[Property('mop', '^https\://linked\.cuzk\.cz/resource/ruian/mop/[0-9]+$', true)]
    public ?string $pragueDistrict = null;

    #[Property('název_mop')]
    public ?Text $pragueDistrictName = null;

    #[Property('vúsc', '^https\://linked\.cuzk\.cz/resource/ruian/vusc/[0-9]+$', true)]
    public ?string $region = null;

    #[Property('název_vúsc')]
    public ?Text $regionName = null;

    #[Property('prvek_rúian', '^https\://linked\.cuzk\.cz/resource/ruian/[^/]+/[0-9]+$', true)]
    public ?string $ruianElement = null;

    #[Property('ulice', '^https\://linked\.cuzk\.cz/resource/ruian/ulice/[0-9]+$', true)]
    public ?string $street = null;

    #[Property('název_ulice')]
    public ?Text $streetName = null;

    #[Property('text')]
    public ?Text $text = null;
}
