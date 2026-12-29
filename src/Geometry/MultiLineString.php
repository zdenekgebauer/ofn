<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Geometry;

final readonly class MultiLineString implements Geometry
{
    /** @param list<LineString> $lines */
    public function __construct(
        public array $lines,
    ) {
    }

    public function toGeoJson(): array
    {
        return [
            'type' => 'MultiLineString',
            'coordinates' => array_map(
                static fn(LineString $part): array => $part->toGeoJson()['coordinates'],
                $this->lines,
            ),
        ];
    }
}
