<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

/**
 * Items of https://data.mvcr.gov.cz/zdroj/číselníky/typy-tříděného-odpadu
 */
enum SortedWasteType: string
{
    case ASBESTOS = self::ITEMS . 'azbest';
    case BEVERAGE_CANS = self::ITEMS . 'plech-nápoje';
    case BEVERAGE_CARTONS = self::ITEMS . 'kartony';
    case BIODEGRADABLE = self::ITEMS . 'bioodpad';
    case BRICKS = self::ITEMS . 'cihly';
    case BUILDING_GLASS = self::ITEMS . 'sklo-stavební';
    case BUILDING_PLASTIC = self::ITEMS . 'plast-stavební';
    case BULKY = self::ITEMS . 'objemný';
    case CABLES = self::ITEMS . 'kabely';
    case CLEAR_GLASS = self::ITEMS . 'sklo-bílé';
    case COLOURED_GLASS = self::ITEMS . 'sklo-barevné';
    case COMPACT_FLUORESCENT_LAMPS = self::ITEMS . 'zářivka';
    case CRUSHED_POLYSTYRENE = self::ITEMS . 'polystyren-drobný';
    case DISCHARGE_LAMPS = self::ITEMS . 'výbojka';
    case EDIBLE_OIL = self::ITEMS . 'olej-jedlý';
    case FOOD_CANS = self::ITEMS . 'plech-potraviny';
    case HALOGEN_BULBS = self::ITEMS . 'halogenka';
    case HAZARDOUS = self::ITEMS . 'nebezpečný';
    case INSULATION = self::ITEMS . 'izolace';
    case IRON = self::ITEMS . 'železo';
    case LARGE_APPLIANCES = self::ITEMS . 'elektro-velké';
    case LARGE_BATTERIES = self::ITEMS . 'baterie-velké';
    case LED_BULBS = self::ITEMS . 'žárovka-ledka';
    case LIGHT_BULBS = self::ITEMS . 'žárovky';
    case LINEAR_FLUORESCENT_LAMPS = self::ITEMS . 'zářivka-lineární';
    case MEDICINES = self::ITEMS . 'léčiva';
    case MIXED_CONSTRUCTION_WASTE = self::ITEMS . 'směs-demolice';
    case MIXED_WASTE = self::ITEMS . 'směsný-odpad';
    case NON_FERROUS_METALS = self::ITEMS . 'kovy-barevné';
    case OTHER_GLASS = self::ITEMS . 'sklo-ostatní';
    case OTHER_HOUSEHOLD_METALS = self::ITEMS . 'kov-ostatní-domácnost';
    case PAPER = self::ITEMS . 'papír';
    case PLASTIC = self::ITEMS . 'plast';
    case REFLECTOR_BULBS = self::ITEMS . 'žárovka-reflektorová';
    case REUSE = self::ITEMS . 're-use';
    case RUBBLE = self::ITEMS . 'suť';
    case SMALL_APPLIANCES = self::ITEMS . 'elektro-malé';
    case SMALL_BATTERIES = self::ITEMS . 'baterie-malé';
    case SMALL_ICT_DEVICES = self::ITEMS . 'elektro-malé-it';
    case SOIL_AND_STONES = self::ITEMS . 'zemina';
    case TECHNICAL_OIL = self::ITEMS . 'olej-technický';
    case TEXTILES = self::ITEMS . 'textil';
    case TILES = self::ITEMS . 'obklady';
    case TYRES = self::ITEMS . 'pneu';
    case WOOD = self::ITEMS . 'dřevo';
    private const string ITEMS = 'https://data.mvcr.gov.cz/zdroj/číselníky/typy-tříděného-odpadu/položky/';
}
