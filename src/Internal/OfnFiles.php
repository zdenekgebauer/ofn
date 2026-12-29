<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Internal;

use function count;
use function in_array;
use function is_string;

/**
 * Layout of the directory with official files, shared with bin/update-ofn.php
 *
 * @internal
 */
final class OfnFiles
{
    private const string GEOJSON_DRAFT_04
        = 'https://raw.githubusercontent.com/ropensci/geojsonlint/master/inst/schema/geojson.json';

    private const string GEOJSON_DRAFT_07 = 'https://geojson.org/schema/GeoJSON.json';

    // OFN refer to GeoJSON schema in draft 04, which opis/json-schema does not support
    private const array SUBSTITUTES = [
        self::GEOJSON_DRAFT_04 => self::GEOJSON_DRAFT_07,
    ];

    /** @return ($url is non-empty-string ? non-empty-string : string) */
    public static function encode(string $url): string
    {
        return implode('', array_map(
            static fn(string $byte): string => $byte >= "\x80" ? rawurlencode($byte) : $byte,
            str_split($url),
        ));
    }

    /** @throws \InvalidArgumentException */
    public static function relativePath(string $url): string
    {
        $parts = parse_url($url);
        $host = $parts['host'] ?? '';
        $path = rawurldecode($parts['path'] ?? '');
        $segments = explode('/', $path);
        if ($host === '' || count($segments) < 2 || in_array('..', $segments, true) || str_contains($path, '\\')) {
            throw new \InvalidArgumentException('Unexpected address of an official file: ' . $url);
        }

        return $host . $path;
    }

    /** @throws \InvalidArgumentException */
    public static function substitute(string $url): string
    {
        $decoded = preg_replace('~#.*$~sD', '', rawurldecode($url));
        if (!is_string($decoded)) {
            throw new \InvalidArgumentException('Unexpected address of an official file: ' . $url);
        }

        return self::SUBSTITUTES[$decoded] ?? $decoded;
    }
}
