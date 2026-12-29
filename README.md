# OFN

Publish data by Czech open formal standards (Otevřené formální normy, <https://ofn.gov.cz/>) as JSON-LD:
fill in plain PHP objects, check them and generate the document.

## Requirements

- PHP 8.4 or newer, tested on PHP 8.4, 8.5 and 8.6
- `ext-json`

No runtime dependencies beyond that. Package `opis/json-schema` is needed only for the optional
[check by official schemas](#check-by-official-schemas).

## Installation

```
composer require zdenekgebauer/ofn
```

## Supported standards

| OFN | Version | Class |
|---|---|---|
| Aktuality | 2020-07-01 | `NewsItem` |
| Nádoby na tříděný odpad | 2022-04-19 | `SortedWasteBin`, `BinSite`, `CollectionArea`, `SortedWasteType` |
| Sběrné dvory | 2022-04-19 | `RecyclingCentre`, `WasteContainer`, `DisposalFee` |
| Sportoviště | 2020-07-01 | `SportsFacility`, `Service` |
| Turistické cíle | 2020-07-01 | `TouristDestination` |
| Události | 2020-07-01 | `Event` |
| Úřední desky | 2021-07-20 | `NoticeBoard`, `Notice`, `Agenda` |

Shared standards used by them:

| OFN | Version | Class |
|---|---|---|
| Bezbariérovost | 2020-07-01 | `Accessibility`, `AccessibilityLevel` |
| Časová specifikace | 2020-07-01 | `TimeSpecification`, `TimeOfDay`, `SpecificFrequency`, `DayOfWeek` |
| Umístění, Adresy | 2020-07-01 | `Location`, `Address`, classes in `Geometry` |
| Kontakty | 2020-07-01 | `Contact` |
| Lidé a osoby | 2020-07-01 | `Person`, `Organization`, `ForeignOrganization`, `PublicAuthority` |
| Digitální objekty | 2020-07-01 | `DigitalObject`, `TermsOfUse` |
| Vstupné | 2020-07-01 | `Admission` |
| Základní datové typy | 2020-07-01 | `Text`, `Moment`, `Interval`, `Quantity`, `Money` |

Names of classes and properties are English, keys of the document are Czech, see [Names](#names).

## Usage

```php
use ZdenekGebauer\Ofn\DigitalObject;
use ZdenekGebauer\Ofn\JsonLdGenerator;
use ZdenekGebauer\Ofn\Moment;
use ZdenekGebauer\Ofn\Notice;
use ZdenekGebauer\Ofn\NoticeBoard;
use ZdenekGebauer\Ofn\PublicAuthority;
use ZdenekGebauer\Ofn\Text;

$notice = new Notice('https://www.mojeobec.cz/deska/12', new Text(['cs' => 'Rozpočet 2026', 'en' => 'Budget 2026']));
$notice->url = 'https://www.mojeobec.cz/deska/12';
$notice->posted = Moment::date(new DateTimeImmutable('2026-01-20'));
// use Moment::unspecified() when the end is not known
$notice->relevantUntil = Moment::dateTime(new DateTimeImmutable('2026-02-05 12:00', new DateTimeZone('Europe/Prague')));

$document = new DigitalObject(null, Text::cs('Rozpočet'));
$document->url = 'https://www.mojeobec.cz/soubory/rozpočet.pdf';
$document->mediaType = 'http://www.iana.org/assignments/media-types/application/pdf';
$notice->documents[] = $document;

$board = new NoticeBoard('https://www.mojeobec.cz/deska', Text::cs('Úřední deska'));
$board->page = 'https://www.mojeobec.cz/deska';
$board->operator = new PublicAuthority(null, Text::cs('Moje obec'));
$board->operator->authorityId = '00600709';
$board->notices[] = $notice;

echo new JsonLdGenerator()->generate($board);
```

The result, formatted for reading:

```json
{
  "@context": "https://ofn.gov.cz/úřední-desky/2021-07-20/kontexty/úřední-deska.jsonld",
  "typ": "Úřední deska",
  "iri": "https://www.mojeobec.cz/deska",
  "název": {"cs": "Úřední deska"},
  "stránka": "https://www.mojeobec.cz/deska",
  "provozovatel": {
    "typ": "Orgán veřejné moci",
    "název": {"cs": "Moje obec"},
    "identifikátor_ovm": "00600709"
  },
  "informace": [
    {
      "typ": ["Digitální objekt", "Informace na úřední desce"],
      "iri": "https://www.mojeobec.cz/deska/12",
      "název": {"cs": "Rozpočet 2026", "en": "Budget 2026"},
      "url": "https://www.mojeobec.cz/deska/12",
      "vyvěšení": {"typ": "Časový okamžik", "datum": "2026-01-20"},
      "relevantní_do": {"typ": "Časový okamžik", "datum_a_čas": "2026-02-05T12:00:00+01:00"},
      "dokument": [
        {
          "typ": "Digitální objekt",
          "název": {"cs": "Rozpočet"},
          "url": "https://www.mojeobec.cz/soubory/rozpočet.pdf",
          "typ_média": "http://www.iana.org/assignments/media-types/application/pdf"
        }
      ]
    }
  ]
}
```

- The generator does not check or change entities. Missing values are omitted, `false` and `0` are kept.
- Texts are written as they are, converting HTML to plain text is up to the application.
- `generateList()` creates a list of entities. `streamList()` yields the same document in parts, so memory does not grow
  with the number of entities. Both throw an exception when a value cannot be written, e.g. a text is not in UTF-8;
  write the parts to a temporary file and rename it when it is complete.

### News, events and other lists

All standards except Úřední desky are published as a list of entities:

```php
use ZdenekGebauer\Ofn\Event;
use ZdenekGebauer\Ofn\Interval;
use ZdenekGebauer\Ofn\JsonLdGenerator;
use ZdenekGebauer\Ofn\Location;
use ZdenekGebauer\Ofn\Moment;
use ZdenekGebauer\Ofn\Text;
use ZdenekGebauer\Ofn\TimeSpecification;

$event = new Event('https://www.mojeobec.cz/akce/1', new Text(['cs' => 'Pouť', 'en' => 'Fair']));
$event->suitableForAnimals = false;
$event->locations[] = new Location(null, Text::cs('Náves'));

$duration = new TimeSpecification();
$duration->interval = new Interval(
    Moment::dateTime(new DateTimeImmutable('2026-07-20 18:00', new DateTimeZone('Europe/Prague'))),
    Moment::unspecified(),
);
$event->duration[] = $duration;

// a related event is a new object with IRI, events must not contain each other
$event->parentEvents[] = new Event('https://www.mojeobec.cz/akce/léto');

echo new JsonLdGenerator()->generateList([$event]);
```

```json
[
  {
    "@context": "https://ofn.gov.cz/události/2020-07-01/kontexty/událost.jsonld",
    "typ": "Událost",
    "iri": "https://www.mojeobec.cz/akce/1",
    "název": {"cs": "Pouť", "en": "Fair"},
    "doba_trvání": [
      {
        "typ": "Časová specifikace",
        "časový_interval": {
          "typ": "Časový interval",
          "začátek": {"typ": "Časový okamžik", "datum_a_čas": "2026-07-20T18:00:00+02:00"},
          "konec": {"typ": "Časový okamžik", "nespecifikovaný": true}
        }
      }
    ],
    "umístění": [{"typ": "Umístění", "název": {"cs": "Náves"}}],
    "vhodné_pro_zvířata": false,
    "zaštiťující_událost": [{"typ": "Událost", "iri": "https://www.mojeobec.cz/akce/léto"}]
  }
]
```

`NewsItem` is used in the same way:

```php
use ZdenekGebauer\Ofn\JsonLdGenerator;
use ZdenekGebauer\Ofn\Moment;
use ZdenekGebauer\Ofn\NewsItem;
use ZdenekGebauer\Ofn\Text;

$news = new NewsItem('https://www.mojeobec.cz/aktuality/1', Text::cs('Odstávka vody'));
$news->created = Moment::date(new DateTimeImmutable('2026-07-20'));
$news->themes[] = 'https://data.mvcr.gov.cz/zdroj/číselníky/témata-událostí/položky/kriminalita-a-bezpečnost';

echo new JsonLdGenerator()->generateList([$news]);
```

```json
[
  {
    "@context": "https://ofn.gov.cz/aktuality/2020-07-01/kontexty/aktualita.jsonld",
    "typ": "Aktualita",
    "iri": "https://www.mojeobec.cz/aktuality/1",
    "název": {"cs": "Odstávka vody"},
    "vytvořeno": {"typ": "Časový okamžik", "datum": "2026-07-20"},
    "téma": ["https://data.mvcr.gov.cz/zdroj/číselníky/témata-událostí/položky/kriminalita-a-bezpečnost"]
  }
]
```

### Points of interest

There is no common standard for points of interest, each kind has its own. Publish each kind as a separate document:

| Kind | Class |
|---|---|
| playgrounds, gyms, swimming pools | `SportsFacility` |
| sights, viewpoints, museums | `TouristDestination` |
| bins for sorted waste | `SortedWasteBin` with `BinSite` |
| recycling centres | `RecyclingCentre` |
| others, e.g. bus stops | [custom entity](#custom-entities) |

```php
use ZdenekGebauer\Ofn\BinSite;
use ZdenekGebauer\Ofn\DayOfWeek;
use ZdenekGebauer\Ofn\Geometry\Point;
use ZdenekGebauer\Ofn\Geometry\Position;
use ZdenekGebauer\Ofn\JsonLdGenerator;
use ZdenekGebauer\Ofn\Location;
use ZdenekGebauer\Ofn\SortedWasteBin;
use ZdenekGebauer\Ofn\SortedWasteType;
use ZdenekGebauer\Ofn\SportsFacility;
use ZdenekGebauer\Ofn\Text;
use ZdenekGebauer\Ofn\TimeOfDay;
use ZdenekGebauer\Ofn\TimeSpecification;

$points = [
    ['kind' => 'sport', 'id' => 1, 'name' => 'Hřiště', 'longitude' => 18.01, 'latitude' => 49.69],
    ['kind' => 'plastic', 'id' => 2, 'name' => 'Pod kostelem', 'longitude' => 18.02, 'latitude' => 49.7],
];

$facilities = [];
$bins = [];
foreach ($points as $point) {
    $iri = 'https://www.mojeobec.cz/místa/' . $point['id'];
    $location = new Location();
    $location->geometry = new Point(new Position($point['longitude'], $point['latitude']));

    if ($point['kind'] === 'sport') {
        $hours = new TimeSpecification();
        $hours->daysOfWeek = [DayOfWeek::SATURDAY, DayOfWeek::SUNDAY];
        $hours->timesOfDay = [TimeOfDay::between('09:00:00', '12:00:00')];
        $facility = new SportsFacility($iri, Text::cs($point['name']));
        $facility->location = $location;
        $facility->openingHours = [$hours];
        $facilities[] = $facility;
    } else {
        $site = new BinSite(null, Text::cs($point['name']));
        $site->location = $location;
        $bin = new SortedWasteBin($iri, Text::cs('Nádoba na plast'));
        $bin->wasteTypes = [SortedWasteType::PLASTIC];
        $bin->sites = [$site];
        $bins[] = $bin;
    }
}

$generator = new JsonLdGenerator();
$documents = ['sportoviště' => $generator->generateList($facilities), 'nádoby' => $generator->generateList($bins)];
echo '{"sportoviště":', $documents['sportoviště'], ',"nádoby":', $documents['nádoby'], '}';
```

```json
{
  "sportoviště": [
    {
      "@context": "https://ofn.gov.cz/sportoviště/2020-07-01/kontexty/sportoviště.jsonld",
      "typ": "Sportoviště",
      "iri": "https://www.mojeobec.cz/místa/1",
      "název": {"cs": "Hřiště"},
      "umístění": {"typ": "Umístění", "geometrie": {"type": "Point", "coordinates": [18.01, 49.69]}},
      "otevírací_doba": [
        {
          "typ": "Časová specifikace",
          "den_v_týdnu": [
            "https://data.mvcr.gov.cz/zdroj/číselníky/dny-v-týdnu/položky/sobota",
            "https://data.mvcr.gov.cz/zdroj/číselníky/dny-v-týdnu/položky/neděle"
          ],
          "časová_doba": [{"typ": "Časová doba", "od": "09:00:00", "do": "12:00:00"}]
        }
      ]
    }
  ],
  "nádoby": [
    {
      "@context": "https://ofn.gov.cz/nádoby-na-tříděný-odpad/2022-04-19/kontexty/nádoby-na-tříděný-odpad.jsonld",
      "typ": "Nádoba na tříděný odpad",
      "iri": "https://www.mojeobec.cz/místa/2",
      "název": {"cs": "Nádoba na plast"},
      "stanoviště_pro_nádoby": [
        {
          "typ": "Stanoviště pro nádoby na tříděný odpad",
          "název": {"cs": "Pod kostelem"},
          "umístění": {"typ": "Umístění", "geometrie": {"type": "Point", "coordinates": [18.02, 49.7]}}
        }
      ],
      "typ_tříděného_odpadu": ["https://data.mvcr.gov.cz/zdroj/číselníky/typy-tříděného-odpadu/položky/plast"]
    }
  ]
}
```

- Items of small codelists are enums (`DayOfWeek`, `SortedWasteType`, `AccessibilityLevel`), items of the others are
  strings with IRI. The validator checks the beginning of IRI, not whether the item exists.
- Opening hours over midnight have to be split into two times of day, a time must not end before it starts.
- The official JSON-LD context of Nádoby na tříděný odpad 2022-04-19 does not know keys `časy_vývozu`, `vymezení`,
  `otevírací_doba` of the site and the date in `nejbližší_vývoz`. They are correct in JSON, but conversion to RDF loses
  them.

### Recycling centres

```php
use ZdenekGebauer\Ofn\Address;
use ZdenekGebauer\Ofn\DayOfWeek;
use ZdenekGebauer\Ofn\DisposalFee;
use ZdenekGebauer\Ofn\JsonLdGenerator;
use ZdenekGebauer\Ofn\Location;
use ZdenekGebauer\Ofn\Money;
use ZdenekGebauer\Ofn\Quantity;
use ZdenekGebauer\Ofn\RecyclingCentre;
use ZdenekGebauer\Ofn\Text;
use ZdenekGebauer\Ofn\TimeOfDay;
use ZdenekGebauer\Ofn\TimeSpecification;
use ZdenekGebauer\Ofn\WasteContainer;

$fee = new DisposalFee();
$fee->prices = [new Money(100, 'http://publications.europa.eu/resource/authority/currency/CZK')];

$container = new WasteContainer(null, Text::cs('Pneumatiky'));
$container->wasteTypes = ['https://data.mvcr.gov.cz/zdroj/číselníky/typy-odpadů/položky/pneumatiky'];
$container->limit = new Quantity(4, 'C62');
$container->fees = [$fee];

$hours = new TimeSpecification();
$hours->daysOfWeek = [DayOfWeek::SATURDAY];
$hours->timesOfDay = [TimeOfDay::between('08:00:00', '12:00:00')];

$centre = new RecyclingCentre('https://www.mojeobec.cz/sběrný-dvůr', Text::cs('Sběrný dvůr'));
$centre->location = new Location();
$centre->location->address = new Address();
$centre->location->address->addressPlace = 'https://linked.cuzk.cz/resource/ruian/adresni-misto/696285';
$centre->openingHours = [$hours];
$centre->containers = [$container];

echo new JsonLdGenerator()->generate($centre);
```

```json
{
  "@context": "https://ofn.gov.cz/sběrné-dvory/2022-04-19/kontexty/sběrné-dvory.jsonld",
  "typ": "Sběrný dvůr",
  "iri": "https://www.mojeobec.cz/sběrný-dvůr",
  "název": {"cs": "Sběrný dvůr"},
  "kontejner": [
    {
      "typ": "Kontejner",
      "název": {"cs": "Pneumatiky"},
      "poplatek": [
        {
          "typ": "Poplatek",
          "cena": [
            {
              "typ": "Částka",
              "výše": 100,
              "měna": "http://publications.europa.eu/resource/authority/currency/CZK"
            }
          ]
        }
      ],
      "omezení": {"typ": "Množství", "hodnota": 4, "jednotka": "C62"},
      "typ_odpadu": ["https://data.mvcr.gov.cz/zdroj/číselníky/typy-odpadů/položky/pneumatiky"]
    }
  ],
  "umístění": {
    "typ": "Umístění",
    "adresa": {
      "typ": "Adresa",
      "adresní_místo": "https://linked.cuzk.cz/resource/ruian/adresni-misto/696285"
    }
  },
  "otevírací_doba": [
    {
      "typ": "Časová specifikace",
      "den_v_týdnu": ["https://data.mvcr.gov.cz/zdroj/číselníky/dny-v-týdnu/položky/sobota"],
      "časová_doba": [{"typ": "Časová doba", "od": "08:00:00", "do": "12:00:00"}]
    }
  ]
}
```

The codelist of types of waste (`typy-odpadů`), which the schema requires, has not been published yet, so
`WasteContainer::$wasteTypes` and `DisposalFee::$wasteTypes` take strings with IRI.

### Geometry

`Location::$geometry` takes a `Point`, `LineString`, `Polygon` or their multiple forms.
`GeometryFactory::fromGeoJson()` creates any of them from GeoJSON (string or decoded array).

## Validation

The validator returns all problems at once and never throws because of the content:

```php
use ZdenekGebauer\Ofn\Geometry\BoundingBox;
use ZdenekGebauer\Ofn\Notice;
use ZdenekGebauer\Ofn\NoticeBoard;
use ZdenekGebauer\Ofn\Organization;
use ZdenekGebauer\Ofn\Text;
use ZdenekGebauer\Ofn\Validator;

$board = new NoticeBoard('https://www.mojeobec.cz/deska');
$board->page = '/deska';
$board->operator = new Organization();
$board->operator->companyId = '600709';
$board->notices[] = new Notice('https://www.mojeobec.cz/deska/12', Text::cs('Rozpočet'));

// the area is optional, positions outside are reported as probably swapped coordinates
$validator = new Validator(new BoundingBox(west: 12.0, south: 48.5, east: 18.9, north: 51.1));
foreach ($validator->validate($board) as $violation) {
    echo $violation->severity->value, ' ', $violation->code->value, ' ', $violation->path, "\n";
}
```

```text
warning missing_recommended /název
error missing_required /informace/0/vyvěšení
error missing_required /informace/0/relevantní_do
error invalid_format /provozovatel/ičo
error invalid_iri /stránka
```

An error means that the document does not conform to the standard, a warning that it does, but is less useful.
Codes are stable (`ViolationCode`), use them to show your own messages; `$violation->message` is in English.
`validateList()` checks a list and starts paths with the position of the entity.

### Check by official schemas

`SchemaValidator` checks a generated document by the official JSON schemas. It needs package `opis/json-schema` and
a directory with the schemas, because this package does not contain them. Download them by the bundled script
(needs `ext-curl`):

```
composer require opis/json-schema
vendor/bin/update-ofn.php ofn
```

The script creates directory `ofn/` with files by their address, e.g.
`https://ofn.gov.cz/věc/2020-07-01/schémata/věc.json` in `ofn/ofn.gov.cz/věc/2020-07-01/schémata/věc.json`; the list of
addresses is in `ofn/sources.txt`. The directory can be filled by hand in the same way. The validator never downloads
anything, a missing schema causes an exception with its address.

```php
use ZdenekGebauer\Ofn\JsonLdGenerator;
use ZdenekGebauer\Ofn\NoticeBoard;
use ZdenekGebauer\Ofn\SchemaValidator;

$document = new JsonLdGenerator()->generate(new NoticeBoard('https://www.mojeobec.cz/deska'));
foreach (new SchemaValidator('ofn')->validate($document, NoticeBoard::class) as $violation) {
    echo $violation->path, ' ', $violation->message, "\n";
}
```

```text
 The required properties (stránka, provozovatel) are missing
```

Errors which the schemas describe in separate parts (`allOf`) are not always reported at once, so check the document
again after a fix. `Validator` reports all problems at once.

The standards refer to a GeoJSON schema in draft 04, which `opis/json-schema` does not support. The official schema
<https://geojson.org/schema/GeoJSON.json> is used instead.

## Publishing

[docs/katalogizace.md](docs/katalogizace.md) (in Czech) describes the way from a generated document to its registration
in the National Data Catalogue: HTTP headers, terms of use, splitting of large data by years and records of datasets.
[examples/catalog](examples/catalog) creates a local catalogue by DCAT-AP-CZ of 2026-09-23.

## Custom entities

Entities for data without their own standard are built from the same parts. The class needs a type, a context and keys
of its properties; the generator and the validator then handle it like any other entity:

```php
use ZdenekGebauer\Ofn\Attribute\Context;
use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Required;
use ZdenekGebauer\Ofn\Attribute\Type;
use ZdenekGebauer\Ofn\Geometry\Point;
use ZdenekGebauer\Ofn\Geometry\Position;
use ZdenekGebauer\Ofn\JsonLdGenerator;
use ZdenekGebauer\Ofn\Location;
use ZdenekGebauer\Ofn\Text;
use ZdenekGebauer\Ofn\Thing;
use ZdenekGebauer\Ofn\Validator;

#[Type('Autobusová zastávka')]
#[Context('https://www.mojeobec.cz/kontexty/zastávka.jsonld')]
#[Required('umístění')]
class BusStop extends Thing
{
    #[Property('umístění')]
    public ?Location $location = null;

    // the second argument is a regular expression for the value, iri: true requires an absolute IRI
    #[Property('číslo', '^[0-9]+$')]
    public ?string $number = null;
}

$stop = new BusStop('https://www.mojeobec.cz/zastávky/náves', Text::cs('Náves'));
$stop->location = new Location();
$stop->location->geometry = new Point(new Position(longitude: 18.01, latitude: 49.69));
$stop->number = '12';

if (new Validator()->validate($stop) === []) {
    echo new JsonLdGenerator()->generate($stop);
}
```

```json
{
  "@context": "https://www.mojeobec.cz/kontexty/zastávka.jsonld",
  "typ": "Autobusová zastávka",
  "iri": "https://www.mojeobec.cz/zastávky/náves",
  "název": {"cs": "Náves"},
  "umístění": {
    "typ": "Umístění",
    "geometrie": {"type": "Point", "coordinates": [18.01, 49.69]}
  },
  "číslo": "12"
}
```

The application publishes the context itself. Extend an existing entity in the same way to add a key; the child inherits
its type, context and required properties.

## Names

English names of properties and Czech keys of the document. Classes also have properties of the class which they extend:
`Thing` or `Agent` (persons and organizations), `Notice` those of `DigitalObject`. `Address`, `TermsOfUse`, `TimeOfDay`,
`SpecificFrequency`, `Interval`, `Money` and `Quantity` have only the listed ones.

| Class | OFN | Properties |
|---|---|---|
| `Accessibility` | Bezbariérovost | `braille` Braillovo_písmo, `childrenLevel` přístupnost_děti_s_doprovodem, `difficultSlope` objekt_obtížný_sklon, `difficultSurface` objekt_obtížný_povrch, `disabledBuildingLevel` tělesně_postižení_objekt_přístupnost, `disabledToiletLevel` tělesně_postižení_toaleta_přístupnost, `guideDog` vodící_pes, `guideLines` vodící_linie, `interiorAccessible` interiér_přístupnost, `interiorLift` interiér_výtah, `interiorLiftHandrail` interiér_výtah_madlo, `interiorLiftSeat` interiér_výtah_sedátko, `interiorMinimumPassage` interiér_minimální_průchod, `interiorPlatform` interiér_plošina, `interiorRamp` interiér_nájezd, `interiorSpiralStaircase` interiér_točité_schodiště, `interiorSteps` interiér_schody, `interiorThresholdHeight` interiér_výška_prahu, `mainEntranceAccessible` vstup_hlavní_vchod, `mainEntranceDoorWidth` vstup_hlavní_šířka_dveří, `mainEntranceLift` vstup_hlavní_výtah, `mainEntranceLiftHandrail` vstup_hlavní_výtah_madlo, `mainEntranceLiftSeat` vstup_hlavní_výtah_sedátko, `mainEntrancePlatform` vstup_hlavní_plošina, `mainEntranceRamp` vstup_hlavní_nájezd, `mainEntranceSteps` vstup_hlavní_schody, `mapped` okamžik_mapování, `mappedBy` mapující_subjekt, `mappedByMethodology` mapování_dle_metodiky, `reservedParking` objekt_vyhrazené_parkování, `seniorsLevel` přístupnost_senioři, `sideEntranceAccessible` vstup_vedlejší_vchod, `sideEntranceDoorWidth` vstup_vedlejší_šířka_dveří, `sideEntranceLift` vstup_vedlejší_výtah, `sideEntranceLiftHandrail` vstup_vedlejší_výtah_madlo, `sideEntranceLiftSeat` vstup_vedlejší_výtah_sedátko, `sideEntrancePlatform` vstup_vedlejší_plošina, `sideEntranceRamp` vstup_vedlejší_nájezd, `sideEntranceSteps` vstup_vedlejší_schody, `toiletAlarmButton` toaleta_signalizační_tlačítko, `toiletChangingTable` toaleta_přebalovací_pult, `toiletDoorWidth` toaleta_šířka_dveří, `toiletEurokey` toaleta_euroklíč, `toiletHandrail` toaleta_wc_madlo, `toiletKey` toaleta_klíč, `toiletSideAccess` toaleta_wc_boční_přístup, `toiletSufficientSeatHeight` toaleta_wc_výška_sedátka, `toiletSufficientSize` toaleta_dostatečný_rozměr, `toiletSufficientWashbasinSpace` toaleta_umyvadlo_dostatečný_prostor, `voiceAssistant` hlasový_asistent |
| `Address` | Adresa | `addressPlace` adresní_místo, `addressPlaceCode` kód_adresního_místa, `cadastralArea` katastrální_území, `cadastralAreaName` název_katastrálního_území, `cityDistrict` momc, `cityDistrictName` název_momc, `district` okres, `districtName` název_okresu, `houseNumber` číslo_domovní, `houseNumberType` typ_čísla_domovního, `municipality` obec, `municipalityName` název_obce, `municipalityPart` část_obce, `municipalityPartName` název_části_obce, `orientationNumber` číslo_orientační, `orientationNumberLetter` znak_čísla_orientačního, `postalCode` psč, `pragueDistrict` mop, `pragueDistrictName` název_mop, `region` vúsc, `regionName` název_vúsc, `ruianElement` prvek_rúian, `street` ulice, `streetName` název_ulice, `text` text |
| `Admission` | Vstupné | `condition` podmínka, `price` cena, `validity` platnost |
| `Agenda` | Agenda | – |
| `Agent` | – | `locations` umístění, `vatId` dič |
| `BinSite` | Stanoviště pro nádoby na tříděný odpad | `administrator` správce, `binCount` počet_nádob, `location` umístění, `openingHours` otevírací_doba, `publiclyAccessible` veřejná_přístupnost |
| `CollectionArea` | Svozová oblast | `administrator` správce, `boundaries` vymezení |
| `Contact` | Kontakt | `dataBoxId` idds, `email` email, `facebook` facebook, `instagram` instagram, `kind` druh, `location` umístění, `mobile` mobil, `phone` telefon, `twitter` twitter, `url` url |
| `DigitalObject` | Digitální objekt | `authors` autor_díla, `curators` kurátor, `databaseAuthors` autor_originální_databáze, `databaseMakers` pořizovatel_databáze, `databaseRightsHolders` vykonavatel_originální_databáze, `mediaType` typ_média, `personalDataControllers` správce_osobních_údajů, `personalDataProcessors` zpracovatel_osobních_údajů, `providers` poskytovatel, `termsOfUse` podmínky_užití, `url` url, `workRightsHolders` vykonavatel_autorské_dílo |
| `DisposalFee` | Poplatek | `prices` cena, `wasteTypes` typ_odpadu |
| `Event` | Událost | `accessibility` bezbariérovost, `admissions` vstupné, `contacts` kontakt, `duration` doba_trvání, `eventTypes` typ_události, `locations` umístění, `longDescription` dlouhý_popis, `mainSponsors` hlavní_sponzor, `mediaPartners` mediální_partner, `organizers` pořadatel, `parentEvents` zaštiťující_událost, `patrons` záštita, `registration` registrace, `sponsors` sponzor, `subEvents` dílčí_událost, `suitableForAnimals` vhodné_pro_zvířata, `suitableForChildren` vhodné_pro_děti, `themes` téma |
| `ForeignOrganization` | Zahraniční osoba | `country` stát_registrace |
| `Interval` | Časový interval | `end` konec, `start` začátek |
| `Location` | Umístění | `address` adresa, `building` budova, `floor` patro, `foreignAddress` zahraniční_adresa_text, `geometry` geometrie, `room` místnost |
| `Money` | Částka | `amount` výše, `currency` měna |
| `NewsItem` | Aktualita | `about` informuje_o, `announcer` oznamovatel, `areas` geografické_území, `themes` téma |
| `Notice` | Digitální objekt, Informace na úřední desce | `agendas` agenda, `approved` schválení, `documents` dokument, `fileNumber` spisová_značka, `locations` umístění, `posted` vyvěšení, `referenceNumber` číslo_jednací, `revision` revize, `subjects` subjekt |
| `NoticeBoard` | Úřední deska | `location` umístění, `notices` informace, `operator` provozovatel, `page` stránka |
| `Organization` | Osoba | `companyId` ičo |
| `Person` | Člověk | `firstName` jméno, `fullName` text, `gender` pohlaví, `lastName` příjmení, `titlesAfter` tituly_za, `titlesBefore` tituly_před |
| `PublicAuthority` | Orgán veřejné moci | `authorityId` identifikátor_ovm, `companyId` ičo |
| `Quantity` | Množství | `unit` jednotka, `value` hodnota |
| `RecyclingCentre` | Sběrný dvůr | `contact` kontakt, `containers` kontejner, `location` umístění, `openingHours` otevírací_doba, `operator` provozovatel, `usageConditions` podmínky_užití |
| `Service` | Služba | – |
| `SortedWasteBin` | Nádoba na tříděný odpad | `administrator` správce, `binType` typ_nádoby, `collectionAreas` svozová_oblast, `collectionTimes` časy_vývozu, `nextCollection` nejbližší_vývoz, `sites` stanoviště_pro_nádoby, `volume` objem, `wasteTypes` typ_tříděného_odpadu |
| `SpecificFrequency` | Specifická frekvence | `dayOfMonth` den_v_měsíci, `hour` hodina, `minute` minuta, `weekOfMonth` týden_v_měsíci, `weekOfYear` týden_v_roce, `yearOfCentury` rok_ve_století, `yearOfDecade` rok_v_desetiletí |
| `SportsFacility` | Sportoviště | `accessibility` bezbariérovost, `additionalServices` doplňková_služba, `admissions` vstupné, `contacts` kontakt, `facilityTypes` typ_sportoviště, `location` umístění, `openingHours` otevírací_doba, `operatingRules` provozní_řád, `operator` provozovatel, `owners` vlastník, `sports` sport, `usageConditions` podmínky_užívání |
| `TermsOfUse` | Podmínky užití | `containsMultipleWorks` obsahuje_více_autorských_děl, `containsPersonalData` obsahuje_osobní_údaje, `containsWork` obsahuje_autorské_dílo, `originalDatabase` originální_databáze, `originalDatabaseLicense` licence_originální_databáze, `protectedDatabase` ochrana_zvláštními_právy_pořizovatele_databáze, `protectedDatabaseLicense` licence_databáze_chráněné_zvláštními_právy_pořizovatele_databáze, `workLicense` licence_autorského_díla |
| `Thing` | – | `attachments` příloha, `created` vytvořeno, `description` popis, `invalidated` zneplatněno, `iri` iri, `name` název, `relevantUntil` relevantní_do, `updated` aktualizováno |
| `TimeOfDay` | Časová doba | `end` do, `start` od, `time` čas |
| `TimeSpecification` | Časová specifikace | `daysOfWeek` den_v_týdnu, `exceptions` výjimka, `frequencies` frekvence, `interval` časový_interval, `moment` časový_okamžik, `otherSpecifications` jiná_časová_specifikace, `periods` časové_období, `repeatCount` počet_opakování, `specificFrequencies` specifická_frekvence, `timesOfDay` časová_doba, `validity` časová_platnost |
| `TouristDestination` | Turistický cíl | `accessibility` bezbariérovost, `admissions` vstupné, `capacity` kapacita, `contacts` kontakt, `destinationType` typ_turistického_cíle, `languages` jazyk, `location` umístění, `openingHours` otevírací_doba, `operator` provozovatel, `owners` vlastník, `publiclyAccessible` veřejná_přístupnost, `smokingAllowed` kouření_povoleno |
| `WasteContainer` | Kontejner | `fees` poplatek, `limit` omezení, `wasteTypes` typ_odpadu |

## Development

Local environment runs on [Lando](https://lando.dev/) (Docker, PHP 8.6 + xdebug, Node.js):

```bash
lando start                # start the environment
lando install              # install dependencies
lando tests                # run the test suite
lando coverage             # test suite with code coverage
lando jsonld               # convert documents generated by tests to RDF, reports lost keys
lando dependency-analyser  # composer.json against the packages and extensions used in src/
lando ecs                  # coding standards (lando ecs-fix to apply)
lando infection            # mutation testing, requires 100 % MSI
lando phpstan              # static analysis, level max
lando rector               # modernization dry-run (lando rector-fix to apply)
lando php bin/update-ofn.php tests/Support/Data/ofn  # update official files used by tests
```

Files in `tests/Support/Data/ofn/` come from <https://ofn.gov.cz/> and <https://geojson.org/>, addresses are in
`sources.txt`. Codelists in `tests/Support/Data/codelists/` come from <https://github.com/datagov-cz/ciselniky>, commit
`88af3626`. They are not part of the package.

## Changelog

See [CHANGELOG.md](CHANGELOG.md).

## License

MIT — see [LICENSE](LICENSE). Official files in `tests/Support/Data/` have their own licenses, mostly CC BY 4.0, see
[LICENSES.md](tests/Support/Data/LICENSES.md).
