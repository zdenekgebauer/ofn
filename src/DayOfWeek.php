<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

/**
 * Items of https://data.mvcr.gov.cz/zdroj/číselníky/dny-v-týdnu
 */
enum DayOfWeek: string
{
    case FRIDAY = self::ITEMS . 'pátek';

    case MONDAY = self::ITEMS . 'pondělí';
    case SATURDAY = self::ITEMS . 'sobota';
    case SUNDAY = self::ITEMS . 'neděle';
    case THURSDAY = self::ITEMS . 'čtvrtek';
    case TUESDAY = self::ITEMS . 'úterý';
    case WEDNESDAY = self::ITEMS . 'středa';
    private const string ITEMS = 'https://data.mvcr.gov.cz/zdroj/číselníky/dny-v-týdnu/položky/';
}
