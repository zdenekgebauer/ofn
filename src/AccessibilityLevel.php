<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

/**
 * Items of https://data.mvcr.gov.cz/zdroj/číselníky/stupně-přístupnosti
 */
enum AccessibilityLevel: string
{
    case ACCESSIBLE = self::ITEMS . 'přístupný';
    case DIFFICULT_OR_INACCESSIBLE = self::ITEMS . 'obtížně-přístupný-nebo-nepřístupný';
    case PARTIALLY_ACCESSIBLE = self::ITEMS . 'částečně-přístupný';
    private const string ITEMS = 'https://data.mvcr.gov.cz/zdroj/číselníky/stupně-přístupnosti/položky/';
}
