<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

#[Type('Bezbariérovost')]
class Accessibility extends Thing
{
    #[Property('Braillovo_písmo')]
    public ?bool $braille = null;

    #[Property('přístupnost_děti_s_doprovodem')]
    public ?AccessibilityLevel $childrenLevel = null;

    #[Property('objekt_obtížný_sklon')]
    public ?bool $difficultSlope = null;

    #[Property('objekt_obtížný_povrch')]
    public ?bool $difficultSurface = null;

    #[Property('tělesně_postižení_objekt_přístupnost')]
    public ?AccessibilityLevel $disabledBuildingLevel = null;

    #[Property('tělesně_postižení_toaleta_přístupnost')]
    public ?AccessibilityLevel $disabledToiletLevel = null;

    #[Property('vodící_pes')]
    public ?bool $guideDog = null;

    #[Property('vodící_linie')]
    public ?bool $guideLines = null;

    #[Property('interiér_přístupnost')]
    public ?bool $interiorAccessible = null;

    #[Property('interiér_výtah')]
    public ?bool $interiorLift = null;

    #[Property('interiér_výtah_madlo')]
    public ?bool $interiorLiftHandrail = null;

    #[Property('interiér_výtah_sedátko')]
    public ?bool $interiorLiftSeat = null;

    #[Property('interiér_minimální_průchod')]
    public ?Quantity $interiorMinimumPassage = null;

    #[Property('interiér_plošina')]
    public ?bool $interiorPlatform = null;

    #[Property('interiér_nájezd')]
    public ?bool $interiorRamp = null;

    #[Property('interiér_točité_schodiště')]
    public ?bool $interiorSpiralStaircase = null;

    #[Property('interiér_schody')]
    public ?int $interiorSteps = null;

    #[Property('interiér_výška_prahu')]
    public ?Quantity $interiorThresholdHeight = null;

    #[Property('vstup_hlavní_vchod')]
    public ?bool $mainEntranceAccessible = null;

    #[Property('vstup_hlavní_šířka_dveří')]
    public ?Quantity $mainEntranceDoorWidth = null;

    #[Property('vstup_hlavní_výtah')]
    public ?bool $mainEntranceLift = null;

    #[Property('vstup_hlavní_výtah_madlo')]
    public ?bool $mainEntranceLiftHandrail = null;

    #[Property('vstup_hlavní_výtah_sedátko')]
    public ?bool $mainEntranceLiftSeat = null;

    #[Property('vstup_hlavní_plošina')]
    public ?bool $mainEntrancePlatform = null;

    #[Property('vstup_hlavní_nájezd')]
    public ?bool $mainEntranceRamp = null;

    #[Property('vstup_hlavní_schody')]
    public ?int $mainEntranceSteps = null;

    #[Property('okamžik_mapování')]
    public ?Moment $mapped = null;

    /** @var list<Agent> */
    #[Property('mapující_subjekt')]
    public array $mappedBy = [];

    #[Property('mapování_dle_metodiky')]
    public ?bool $mappedByMethodology = null;

    #[Property('objekt_vyhrazené_parkování')]
    public ?bool $reservedParking = null;

    #[Property('přístupnost_senioři')]
    public ?AccessibilityLevel $seniorsLevel = null;

    #[Property('vstup_vedlejší_vchod')]
    public ?bool $sideEntranceAccessible = null;

    #[Property('vstup_vedlejší_šířka_dveří')]
    public ?Quantity $sideEntranceDoorWidth = null;

    #[Property('vstup_vedlejší_výtah')]
    public ?bool $sideEntranceLift = null;

    #[Property('vstup_vedlejší_výtah_madlo')]
    public ?bool $sideEntranceLiftHandrail = null;

    #[Property('vstup_vedlejší_výtah_sedátko')]
    public ?bool $sideEntranceLiftSeat = null;

    #[Property('vstup_vedlejší_plošina')]
    public ?bool $sideEntrancePlatform = null;

    #[Property('vstup_vedlejší_nájezd')]
    public ?bool $sideEntranceRamp = null;

    #[Property('vstup_vedlejší_schody')]
    public ?int $sideEntranceSteps = null;

    #[Property('toaleta_signalizační_tlačítko')]
    public ?bool $toiletAlarmButton = null;

    #[Property('toaleta_přebalovací_pult')]
    public ?bool $toiletChangingTable = null;

    #[Property('toaleta_šířka_dveří')]
    public ?Quantity $toiletDoorWidth = null;

    #[Property('toaleta_euroklíč')]
    public ?bool $toiletEurokey = null;

    #[Property('toaleta_wc_madlo')]
    public ?bool $toiletHandrail = null;

    #[Property('toaleta_klíč')]
    public ?bool $toiletKey = null;

    #[Property('toaleta_wc_boční_přístup')]
    public ?Quantity $toiletSideAccess = null;

    #[Property('toaleta_wc_výška_sedátka')]
    public ?bool $toiletSufficientSeatHeight = null;

    #[Property('toaleta_dostatečný_rozměr')]
    public ?bool $toiletSufficientSize = null;

    #[Property('toaleta_umyvadlo_dostatečný_prostor')]
    public ?bool $toiletSufficientWashbasinSpace = null;

    #[Property('hlasový_asistent')]
    public ?bool $voiceAssistant = null;
}
