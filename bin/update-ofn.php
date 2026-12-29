#!/usr/bin/env php
<?php

declare(strict_types=1);

use ZdenekGebauer\Ofn\Internal\OfnFiles;

require_once __DIR__ . '/../src/Internal/OfnFiles.php';

const OFN_BASE_URL = 'https://ofn.gov.cz/';

// records of the National Data Catalogue have a different layout of files
const OFN_CATALOG_FILES = [
    'dcat-ap-cz-otevřená-data/2026-09-23/datová-sada/kontext.jsonld',
    'dcat-ap-cz-otevřená-data/2026-09-23/datová-sada/schéma.json',
    'dcat-ap-cz-otevřená-data/2026-09-23/série-datových-sad/kontext.jsonld',
    'dcat-ap-cz-otevřená-data/2026-09-23/série-datových-sad/schéma.json',
    'dcat-ap-cz-rozhraní-katalogů-dat/2026-09-23/katalog/kontext.jsonld',
    'dcat-ap-cz-rozhraní-katalogů-dat/2026-09-23/katalog/schéma.json',
];

const OFN_EXTENSIONS = [
    'kontexty' => '.jsonld',
    'příklady' => '.jsonld',
    'schémata' => '.json',
];

const OFN_STANDARDS = [
    'adresy/2020-07-01' => [
        'kontexty' => ['adresa'],
        'příklady' => ['0', '2', '3'],
        'schémata' => ['adresa'],
    ],
    'aktuality/2020-07-01' => [
        'kontexty' => ['aktualita'],
        'příklady' => ['1', '2', '3'],
        'schémata' => ['aktualita', 'aktuality'],
    ],
    'bezbariérovost/2020-07-01' => [
        'kontexty' => ['bezbariérovost'],
        'příklady' => ['1', '2', '3', '4'],
        'schémata' => ['bezbariérovost'],
    ],
    'digitální-objekty/2020-07-01' => [
        'kontexty' => ['digitální-objekt'],
        'příklady' => ['1', '2', '3'],
        'schémata' => ['digitální-objekt', 'digitální-objekty'],
    ],
    'kontakty/2020-07-01' => [
        'kontexty' => ['kontakt'],
        'příklady' => ['1', '2', '3'],
        'schémata' => ['kontakt', 'kontakty'],
    ],
    'lidé-a-osoby/2020-07-01' => [
        'kontexty' => ['člověk-či-osoba'],
        'příklady' => ['1', '2', '3', '4', '5', '6'],
        'schémata' => ['osoba', 'ovm', 'člověk', 'člověk-či-osoba'],
    ],
    'nádoby-na-tříděný-odpad/2022-04-19' => [
        'kontexty' => ['nádoby-na-tříděný-odpad'],
        'příklady' => ['1', '2', '3'],
        'schémata' => ['nádoba-na-tříděný-odpad', 'nádoby-na-tříděný-odpad'],
    ],
    'sběrné-dvory/2022-04-19' => [
        'kontexty' => ['sběrné-dvory'],
        'příklady' => ['1', '2', '3'],
        'schémata' => ['sběrné-dvory', 'sběrný-dvůr'],
    ],
    'sportoviště/2020-07-01' => [
        'kontexty' => ['sportoviště'],
        'příklady' => ['1', '2', '3'],
        'schémata' => ['seznam-sportovišť', 'sportoviště'],
    ],
    'turistické-cíle/2020-07-01' => [
        'kontexty' => ['turistický-cíl'],
        'příklady' => ['1', '2', '3'],
        'schémata' => ['turistické-cíle', 'turistický-cíl'],
    ],
    'události/2020-07-01' => [
        'kontexty' => ['událost'],
        'příklady' => ['1', '2', '3'],
        'schémata' => ['událost', 'události'],
    ],
    'umístění/2020-07-01' => [
        'kontexty' => ['umístění'],
        'příklady' => ['0', '1', '2'],
        'schémata' => ['umístění'],
    ],
    'vstupné/2020-07-01' => [
        'kontexty' => ['vstupné'],
        'příklady' => ['1', '2'],
        'schémata' => ['vstupné', 'více-vstupných'],
    ],
    'věc/2020-07-01' => [
        'kontexty' => ['věc'],
        'příklady' => ['1', '2', '3'],
        'schémata' => ['věc'],
    ],
    'základní-datové-typy/2020-07-01' => [
        'kontexty' => ['jednotková-částka', 'množství', 'časový-interval', 'časový-okamžik', 'částka'],
        'příklady' => [
            'jednotková-částka',
            'množství',
            'časový-interval',
            'časový-interval-otevřený',
            'časový-okamžik',
            'časový-okamžik-nespecifikovaný',
            'částka',
        ],
        'schémata' => [
            'jednotková-částka',
            'množství',
            'text',
            'více-textů',
            'časový-interval',
            'časový-okamžik',
            'částka',
        ],
    ],
    'úřední-desky/2021-07-20' => [
        'kontexty' => ['úřední-deska'],
        'příklady' => ['1', '2', '3', '4'],
        'schémata' => ['úřední-deska'],
    ],
    'časová-specifikace/2020-07-01' => [
        'kontexty' => ['časová-specifikace'],
        'příklady' => ['1', '2', '3', '4', '5', '6', '7', '8', '9', '10', '11', '12'],
        'schémata' => ['seznam-časových-specifikací', 'časová-specifikace'],
    ],
];

/**
 * @throws RuntimeException
 */
function ofnRequest(string $url): CurlHandle
{
    if ($url === '') {
        throw new RuntimeException('Address must not be empty');
    }

    $request = curl_init();
    curl_setopt_array($request, [
        CURLOPT_FAILONERROR => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_PROTOCOLS_STR => 'https',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT => 20,
        CURLOPT_URL => OfnFiles::encode($url),
        CURLOPT_USERAGENT => 'update-ofn',
    ]);

    return $request;
}

/**
 * @param list<string> $urls
 *
 * @throws RuntimeException
 *
 * @return array<string, string> content of successfully downloaded JSON documents by URL
 */
function ofnDownloadBatch(array $urls): array
{
    $multi = curl_multi_init();
    curl_multi_setopt($multi, CURLMOPT_MAX_TOTAL_CONNECTIONS, 6);
    $requests = [];
    foreach ($urls as $url) {
        $requests[$url] = ofnRequest($url);
        curl_multi_add_handle($multi, $requests[$url]);
    }

    do {
        $status = curl_multi_exec($multi, $running);
        curl_multi_select($multi);
    } while ($running > 0 && $status === CURLM_OK);

    $contents = [];
    foreach ($requests as $url => $request) {
        $content = (string)curl_multi_getcontent($request);
        if (curl_getinfo($request, CURLINFO_HTTP_CODE) === 200 && json_validate($content)) {
            $contents[$url] = $content;
        }
    }

    return $contents;
}

/**
 * @param list<string> $urls
 *
 * @throws RuntimeException
 *
 * @return array<string, string> content by URL
 */
function ofnDownload(array $urls): array
{
    $contents = [];
    for ($attempt = 0; $attempt < 3 && $urls !== []; $attempt++) {
        $contents += ofnDownloadBatch($urls);
        $urls = array_values(array_diff($urls, array_keys($contents)));
    }

    if ($urls !== []) {
        throw new RuntimeException("Cannot download a JSON document from\n" . implode("\n", $urls));
    }

    return $contents;
}

/**
 * @return list<string>
 */
function ofnReferences(mixed $node): array
{
    if (!is_array($node)) {
        return [];
    }

    $references = [];
    foreach ($node as $key => $value) {
        if (in_array($key, ['$ref', '@context', '@import'], true)) {
            $urls = array_filter(is_array($value) && array_is_list($value) ? $value : [$value], is_string(...));
            array_push($references, ...array_values(array_filter(
                $urls,
                static fn(string $url): bool => str_starts_with($url, 'https://'),
            )));
        }

        array_push($references, ...ofnReferences($value));
    }

    return $references;
}

/**
 * @return list<string>
 */
function ofnStartUrls(): array
{
    $urls = array_map(static fn(string $file): string => OFN_BASE_URL . $file, OFN_CATALOG_FILES);
    foreach (OFN_STANDARDS as $standard => $directories) {
        foreach ($directories as $directory => $names) {
            foreach ($names as $name) {
                $urls[] = OFN_BASE_URL . $standard . '/' . $directory . '/' . $name . OFN_EXTENSIONS[$directory];
            }
        }
    }

    return $urls;
}

/**
 * @throws RuntimeException
 *
 * @return array<string, string> content by URL
 */
function ofnDownloadAll(): array
{
    $files = [];
    $queue = ofnStartUrls();
    while ($queue !== []) {
        $contents = ofnDownload($queue);
        $files += $contents;
        $references = [];
        foreach ($contents as $content) {
            array_push($references, ...ofnReferences(json_decode($content, true)));
        }

        $urls = array_unique(array_map(OfnFiles::substitute(...), $references));
        $queue = array_values(array_diff($urls, array_keys($files)));
    }

    ksort($files, SORT_STRING);

    return $files;
}

/**
 * @throws RuntimeException
 */
function ofnWrite(string $file, string $content): bool
{
    if (is_file($file) && file_get_contents($file) === $content) {
        return false;
    }

    $directory = dirname($file);
    if (!is_dir($directory) && !mkdir($directory, 0777, true)) {
        throw new RuntimeException('Cannot create directory ' . $directory);
    }

    if (file_put_contents($file, $content) === false) {
        throw new RuntimeException('Cannot write file ' . $file);
    }

    return true;
}

if (!extension_loaded('curl')) {
    fwrite(STDERR, "PHP extension curl is required\n");
    exit(2);
}

$target = rtrim($argv[1] ?? '', '/');
if ($target === '') {
    fwrite(STDERR, "Usage: update-ofn.php <directory>\n");
    exit(2);
}

try {
    $files = ofnDownloadAll();
    $changed = 0;
    foreach ($files as $url => $content) {
        $changed += (int)ofnWrite($target . '/' . OfnFiles::relativePath($url), $content);
    }

    $changed += (int)ofnWrite($target . '/sources.txt', implode("\n", array_keys($files)) . "\n");
} catch (Exception $exception) {
    fwrite(STDERR, $exception->getMessage() . "\n");
    exit(1);
}

printf("%d files, %d changed\n", count($files) + 1, $changed);
