<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Geometry;

use function array_is_list;
use function count;
use function is_array;
use function is_float;
use function is_int;
use function is_string;

final class GeometryFactory
{
    /**
     * @param array<mixed>|string $geoJson geometry as JSON or decoded to an array
     *
     * @throws \InvalidArgumentException
     */
    public static function fromGeoJson(array|string $geoJson): Geometry
    {
        if (is_string($geoJson)) {
            $geoJson = self::decode($geoJson);
        }

        $type = $geoJson['type'] ?? null;
        $coordinates = $geoJson['coordinates'] ?? null;

        return match ($type) {
            'Point' => new Point(self::position($coordinates)),
            'LineString' => new LineString(self::positions($coordinates)),
            'Polygon' => self::polygon($coordinates),
            'MultiPoint' => new MultiPoint(self::positions($coordinates)),
            'MultiLineString' => new MultiLineString(array_map(
                static fn(mixed $line): LineString => new LineString(self::positions($line)),
                self::list($coordinates),
            )),
            'MultiPolygon' => new MultiPolygon(array_map(self::polygon(...), self::list($coordinates))),
            default => throw new \InvalidArgumentException(
                'Unsupported type of GeoJSON geometry: ' . (is_string($type) ? $type : get_debug_type($type)),
            ),
        };
    }

    /**
     * @throws \InvalidArgumentException
     *
     * @return array<mixed>
     */
    private static function decode(string $geoJson): array
    {
        try {
            $data = json_decode($geoJson, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $jsonException) {
            throw new \InvalidArgumentException('GeoJSON is not a valid JSON', 0, $jsonException);
        }

        return is_array($data) ? $data : throw new \InvalidArgumentException('GeoJSON must be an object');
    }

    /**
     * @throws \InvalidArgumentException
     *
     * @return list<mixed>
     */
    private static function list(mixed $value): array
    {
        return is_array($value) && array_is_list($value)
            ? $value
            : throw new \InvalidArgumentException('GeoJSON coordinates must be an array');
    }

    /** @throws \InvalidArgumentException */
    private static function polygon(mixed $value): Polygon
    {
        $rings = array_map(self::positions(...), self::list($value));
        if ($rings === []) {
            throw new \InvalidArgumentException('GeoJSON polygon must have an exterior ring');
        }

        return new Polygon($rings[0], array_slice($rings, 1));
    }

    /** @throws \InvalidArgumentException */
    private static function position(mixed $value): Position
    {
        $numbers = [];
        foreach (self::list($value) as $number) {
            $numbers[] = is_int($number) || is_float($number)
                ? $number
                : throw new \InvalidArgumentException('GeoJSON position must contain only numbers');
        }

        if (count($numbers) !== 2 && count($numbers) !== 3) {
            throw new \InvalidArgumentException('GeoJSON position must have two or three numbers');
        }

        return new Position($numbers[0], $numbers[1], $numbers[2] ?? null);
    }

    /**
     * @throws \InvalidArgumentException
     *
     * @return list<Position>
     */
    private static function positions(mixed $value): array
    {
        return array_map(self::position(...), self::list($value));
    }
}
