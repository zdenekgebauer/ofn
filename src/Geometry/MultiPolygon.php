<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Geometry;

final readonly class MultiPolygon implements Geometry
{
    /** @param list<Polygon> $polygons */
    public function __construct(
        public array $polygons,
    ) {
    }

    public function toGeoJson(): array
    {
        return [
            'type' => 'MultiPolygon',
            'coordinates' => array_map(
                static fn(Polygon $part): array => $part->toGeoJson()['coordinates'],
                $this->polygons,
            ),
        ];
    }
}
