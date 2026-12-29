<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Geometry;

final readonly class LineString implements Geometry
{
    /** @param list<Position> $positions */
    public function __construct(
        public array $positions,
    ) {
    }

    public function toGeoJson(): array
    {
        return [
            'type' => 'LineString',
            'coordinates' => array_map(static fn(Position $position): array => $position->toArray(), $this->positions),
        ];
    }
}
