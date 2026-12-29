<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Geometry;

interface Geometry
{
    /** @return array{type: string, coordinates: list<mixed>} */
    public function toGeoJson(): array;
}
