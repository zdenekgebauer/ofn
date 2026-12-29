<?php

declare(strict_types=1);

// Creates files of a local catalogue for the National Data Catalogue, interface "DCAT-AP Dokumenty".
// Usage: php build.php <directory>, data are in config.php, the procedure is described in docs/katalogizace.md

const CATALOG_CONTEXT = 'https://ofn.gov.cz/dcat-ap-cz-rozhraní-katalogů-dat/2026-09-23/katalog/kontext.jsonld';

const DATABASE_RIGHTS = 'https://data.gov.cz/podmínky-užití/není-chráněna-zvláštním-právem-pořizovatele-databáze/';

const DATASET_CONTEXT = 'https://ofn.gov.cz/dcat-ap-cz-otevřená-data/2026-09-23/datová-sada/kontext.jsonld';

const EU_AUTHORITY = 'http://publications.europa.eu/resource/authority/';

const NO_PERSONAL_DATA = 'https://data.gov.cz/podmínky-užití/neobsahuje-osobní-údaje/';

// marks open data, the standard requires it for datasets, distributions and series
const OPEN_DATA_ACT = 'https://www.e-sbirka.cz/eli/cz/sb/1999/106/2025-08-19';

const PERSONAL_DATA = 'https://data.gov.cz/podmínky-užití/obsahuje-osobní-údaje/';

const SERIES_CONTEXT = 'https://ofn.gov.cz/dcat-ap-cz-otevřená-data/2026-09-23/série-datových-sad/kontext.jsonld';

const TERMS_OF_USE = 'https://data.gov.cz/podmínky-užití/';

/**
 * @param array{
 *     baseUrl: string,
 *     catalog: array{title: string, description: string, homepage: string},
 *     publisher: string,
 *     contact: array{name: string, email: string},
 * } $config
 * @param list<string> $names names of datasets and series
 * @return array<string, mixed>
 */
function createCatalog(array $config, array $names): array
{
    $iri = $config['baseUrl'] . 'katalog.jsonld';

    return [
        '@context' => CATALOG_CONTEXT,
        'iri' => $iri,
        'typ' => 'Katalog',
        'název' => [
            'cs' => $config['catalog']['title'],
        ],
        'popis' => [
            'cs' => $config['catalog']['description'],
        ],
        'poskytovatel' => $config['publisher'],
        'kontaktní_bod' => createContact($config['contact']),
        'domovská_stránka' => $config['catalog']['homepage'],
        // has to be the address of this file, which is also registered in the national catalogue
        'přístupový_bod' => $iri,
        'datová_sada' => array_map(
            static fn(string $name): string => $config['baseUrl'] . $name . '.jsonld',
            $names,
        ),
    ];
}

/**
 * @param array{name: string, email: string} $contact
 * @return array<string, mixed>
 */
function createContact(array $contact): array
{
    return [
        'typ' => 'Organizace',
        'jméno' => [
            'cs' => $contact['name'],
        ],
        'e-mail' => 'mailto:' . $contact['email'],
    ];
}

/**
 * @param array{
 *     url: string,
 *     schema: string,
 *     containsPersonalData: bool,
 * } $dataset
 * @return array<string, mixed>
 */
function createDistribution(string $iri, array $dataset): array
{
    return [
        'iri' => $iri . '#distribuce',
        'typ' => 'Distribuce',
        'název' => [
            'cs' => 'JSON-LD',
        ],
        // check these terms for your data, see docs/katalogizace.md
        'podmínky_užití' => [
            'typ' => 'Specifikace podmínek užití',
            'autorské_dílo' => TERMS_OF_USE . 'neobsahuje-autorská-díla/',
            'databáze_jako_autorské_dílo' => TERMS_OF_USE . 'není-autorskoprávně-chráněnou-databází/',
            'databáze_chráněná_zvláštními_právy' => DATABASE_RIGHTS,
            'osobní_údaje' => $dataset['containsPersonalData'] ? PERSONAL_DATA : NO_PERSONAL_DATA,
        ],
        'přístupové_url' => $dataset['url'],
        'soubor_ke_stažení' => $dataset['url'],
        'formát' => EU_AUTHORITY . 'file-type/JSON_LD',
        'typ_média' => 'http://www.iana.org/assignments/media-types/application/ld+json',
        'schéma' => $dataset['schema'],
        'právní_předpis' => [OPEN_DATA_ACT],
    ];
}

/**
 * @param array{
 *     baseUrl: string,
 *     publisher: string,
 *     territory: string,
 *     contact: array{name: string, email: string},
 * } $config
 * @param array{title: string, description: string, keywords: list<string>, frequency: string} $record
 * @return array<string, mixed> properties common to datasets and series
 */
function createRecord(array $config, string $name, array $record): array
{
    return [
        'iri' => $config['baseUrl'] . $name . '.jsonld',
        'název' => [
            'cs' => $record['title'],
        ],
        'popis' => [
            'cs' => $record['description'],
        ],
        'poskytovatel' => $config['publisher'],
        'téma' => [EU_AUTHORITY . 'data-theme/GOVE'],
        'periodicita_aktualizace' => EU_AUTHORITY . 'frequency/' . $record['frequency'],
        'klíčové_slovo' => [
            'cs' => $record['keywords'],
        ],
        'prvek_rúian' => [$config['territory']],
        'kontaktní_bod' => createContact($config['contact']),
        'právní_předpis' => [OPEN_DATA_ACT],
    ];
}

/**
 * @param array<string, mixed> $document
 *
 * @throws JsonException
 * @throws RuntimeException
 */
function writeDocument(string $file, array $document): void
{
    $flags = JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE;
    // readers never see an incomplete file
    $temporary = $file . '.tmp';
    if (
        file_put_contents($temporary, json_encode($document, $flags) . "\n") === false
        || !rename($temporary, $file)
    ) {
        throw new RuntimeException('Cannot write file ' . $file);
    }
}

$directory = rtrim($argv[1] ?? '', '/');
if (!is_dir($directory)) {
    fwrite(STDERR, "Usage: php build.php <existing directory>\n");
    exit(2);
}

/**
 * @var array{
 *     baseUrl: string,
 *     catalog: array{title: string, description: string, homepage: string},
 *     publisher: string,
 *     territory: string,
 *     contact: array{name: string, email: string},
 *     series: array<string, array{title: string, description: string, keywords: list<string>, frequency: string}>,
 *     datasets: array<string, array{
 *         title: string,
 *         description: string,
 *         keywords: list<string>,
 *         frequency: string,
 *         url: string,
 *         specification: string,
 *         schema: string,
 *         containsPersonalData: bool,
 *         series?: string,
 *         year?: int,
 *     }>,
 * } $config
 */
$config = require __DIR__ . '/config.php';
$documents = [];
foreach ($config['series'] as $name => $series) {
    $documents[$name] = [
        '@context' => SERIES_CONTEXT,
        'typ' => 'Série datových sad',
    ]
        + createRecord($config, $name, $series);
}

foreach ($config['datasets'] as $name => $dataset) {
    $document = [
        '@context' => DATASET_CONTEXT,
        'typ' => 'Datová sada',
    ] + createRecord($config, $name, $dataset);
    if (isset($dataset['series'])) {
        $document['je_součástí'] = $config['baseUrl'] . $dataset['series'] . '.jsonld';
    }

    if (isset($dataset['year'])) {
        $document['časové_pokrytí'] = [
            'typ' => 'Časový interval',
            'začátek' => $dataset['year'] . '-01-01',
            'konec' => $dataset['year'] . '-12-31',
        ];
    }

    $document['specifikace'] = [$dataset['specification']];
    $document['distribuce'] = [createDistribution($config['baseUrl'] . $name . '.jsonld', $dataset)];
    $documents[$name] = $document;
}

foreach ($documents as $name => $document) {
    writeDocument($directory . '/' . $name . '.jsonld', $document);
}

// the last one, so that the catalogue never refers to missing files
writeDocument($directory . '/katalog.jsonld', createCatalog($config, array_keys($documents)));
printf("%d files\n", count($documents) + 1);
