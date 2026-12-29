<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Geometry;

/**
 * Coordinates in WGS84
 */
final readonly class Position
{
    public function __construct(
        public float $longitude,
        public float $latitude,
        public ?float $altitude = null,
    ) {
    }

    /** @return list<float> */
    public function toArray(): array
    {
        return $this->altitude === null
            ? [$this->longitude, $this->latitude]
            : [$this->longitude, $this->latitude, $this->altitude];
    }
}
