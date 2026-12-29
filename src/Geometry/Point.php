<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Geometry;

final readonly class Point implements Geometry
{
    public function __construct(
        public Position $position,
    ) {
    }

    public function toGeoJson(): array
    {
        return [
            'type' => 'Point',
            'coordinates' => $this->position->toArray(),
        ];
    }
}
