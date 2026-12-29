<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Geometry;

/**
 * Area in WGS84 where the published data are expected
 */
final readonly class BoundingBox
{
    public function __construct(
        public float $west,
        public float $south,
        public float $east,
        public float $north,
    ) {
    }

    public function contains(Position $position): bool
    {
        return $position->longitude >= $this->west
            && $position->longitude <= $this->east
            && $position->latitude >= $this->south
            && $position->latitude <= $this->north;
    }
}
