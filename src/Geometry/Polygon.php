<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Geometry;

final readonly class Polygon implements Geometry
{
    /**
     * @param list<Position> $exterior closed ring, counterclockwise
     * @param list<list<Position>> $holes closed rings, clockwise
     */
    public function __construct(
        public array $exterior,
        public array $holes = [],
    ) {
    }

    /** @return non-empty-list<list<Position>> exterior followed by holes */
    public function rings(): array
    {
        return [$this->exterior, ...$this->holes];
    }

    public function toGeoJson(): array
    {
        return [
            'type' => 'Polygon',
            'coordinates' => array_map(
                static fn(array $ring): array => new LineString($ring)->toGeoJson()['coordinates'],
                $this->rings(),
            ),
        ];
    }
}
