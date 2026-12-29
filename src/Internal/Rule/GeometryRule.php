<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Internal\Rule;

use ZdenekGebauer\Ofn\Geometry\BoundingBox;
use ZdenekGebauer\Ofn\Geometry\Geometry;
use ZdenekGebauer\Ofn\Geometry\LineString;
use ZdenekGebauer\Ofn\Geometry\MultiLineString;
use ZdenekGebauer\Ofn\Geometry\MultiPoint;
use ZdenekGebauer\Ofn\Geometry\MultiPolygon;
use ZdenekGebauer\Ofn\Geometry\Point;
use ZdenekGebauer\Ofn\Geometry\Polygon;
use ZdenekGebauer\Ofn\Geometry\Position;
use ZdenekGebauer\Ofn\Violation;
use ZdenekGebauer\Ofn\ViolationCode;

use function count;

/**
 * @internal
 */
final readonly class GeometryRule
{
    public function __construct(
        private ?BoundingBox $expectedArea,
    ) {
    }

    /** @return \Generator<int, Violation> */
    public function check(Geometry $geometry, string $path): \Generator
    {
        $path .= '/coordinates';
        yield from match (true) {
            $geometry instanceof Point => $this->position($geometry->position, $path),
            $geometry instanceof LineString => $this->line($geometry, $path),
            $geometry instanceof Polygon => $this->polygon($geometry, $path),
            $geometry instanceof MultiPoint => $this->positions($geometry->positions, $path),
            $geometry instanceof MultiLineString => $this->each($geometry->lines, $path, $this->line(...)),
            $geometry instanceof MultiPolygon => $this->each($geometry->polygons, $path, $this->polygon(...)),
            default => [],
        };
    }

    /**
     * @template T
     *
     * @param list<T> $items
     * @param \Closure(T, string): \Generator<int, Violation> $check
     * @return \Generator<int, Violation>
     */
    private function each(array $items, string $path, \Closure $check): \Generator
    {
        foreach ($items as $index => $item) {
            yield from $check($item, $path . '/' . $index);
        }
    }

    /** @return \Generator<int, Violation> */
    private function line(LineString $line, string $path): \Generator
    {
        if (count($line->positions) < 2) {
            yield Violation::error(ViolationCode::LINE_TOO_SHORT, $path, 'Line must have at least two positions');
        }

        yield from $this->positions($line->positions, $path);
    }

    /** @return \Generator<int, Violation> */
    private function polygon(Polygon $polygon, string $path): \Generator
    {
        foreach ($polygon->rings() as $index => $ring) {
            yield from $this->ring($ring, $index === 0, $path . '/' . $index);
        }
    }

    /** @return \Generator<int, Violation> */
    private function position(Position $position, string $path): \Generator
    {
        // conditions are positive so that NAN is out of range too
        if (!(abs($position->longitude) <= 180.0) || !(abs($position->latitude) <= 90.0)) {
            yield Violation::error(
                ViolationCode::COORDINATES_OUT_OF_RANGE,
                $path,
                sprintf('Longitude %s or latitude %s is out of range', $position->longitude, $position->latitude),
            );
        } elseif ($this->expectedArea?->contains($position) === false) {
            yield Violation::warning(
                ViolationCode::OUTSIDE_EXPECTED_AREA,
                $path,
                sprintf(
                    'Longitude %s, latitude %s is outside the expected area, coordinates may be swapped',
                    $position->longitude,
                    $position->latitude,
                ),
            );
        }

        if ($position->altitude !== null && !is_finite($position->altitude)) {
            yield Violation::error(ViolationCode::INVALID_NUMBER, $path, 'Altitude is not a finite number');
        }
    }

    /**
     * @param list<Position> $positions
     * @return \Generator<int, Violation>
     */
    private function positions(array $positions, string $path): \Generator
    {
        yield from $this->each($positions, $path, $this->position(...));
    }

    /**
     * @param list<Position> $ring
     * @return \Generator<int, Violation>
     */
    private function ring(array $ring, bool $isExterior, string $path): \Generator
    {
        $isLongEnough = count($ring) >= 4;
        $isClosed = $ring !== [] && $ring[0]->toArray() === $ring[count($ring) - 1]->toArray();
        if (!$isLongEnough) {
            yield Violation::error(ViolationCode::RING_TOO_SHORT, $path, 'Ring must have at least four positions');
        }

        if (!$isClosed) {
            yield Violation::error(ViolationCode::RING_NOT_CLOSED, $path, 'Ring must end with its first position');
        }

        $area = $isLongEnough && $isClosed ? $this->signedArea($ring) : 0.0;
        if ($isExterior ? $area < 0.0 : $area > 0.0) {
            yield Violation::warning(
                ViolationCode::RING_ORIENTATION,
                $path,
                $isExterior ? 'Exterior ring should be counterclockwise' : 'Hole should be clockwise',
            );
        }

        yield from $this->positions($ring, $path);
    }

    /**
     * @param non-empty-list<Position> $ring
     * @return float double of the area, positive for a counterclockwise ring
     */
    private function signedArea(array $ring): float
    {
        $area = 0.0;
        $origin = $ring[0];
        $previous = $origin;
        foreach ($ring as $position) {
            $area += ($previous->longitude - $origin->longitude) * ($position->latitude - $origin->latitude)
                - ($position->longitude - $origin->longitude) * ($previous->latitude - $origin->latitude);
            $previous = $position;
        }

        return $area;
    }
}
