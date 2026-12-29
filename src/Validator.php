<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Geometry\BoundingBox;
use ZdenekGebauer\Ofn\Geometry\Geometry;
use ZdenekGebauer\Ofn\Internal\MetadataReader;
use ZdenekGebauer\Ofn\Internal\PropertyMetadata;
use ZdenekGebauer\Ofn\Internal\Rule\GeometryRule;
use ZdenekGebauer\Ofn\Internal\Rule\RequiredRule;
use ZdenekGebauer\Ofn\Internal\Rule\StringRule;
use ZdenekGebauer\Ofn\Internal\Rule\TextRule;
use ZdenekGebauer\Ofn\Internal\Rule\TimeRule;
use ZdenekGebauer\Ofn\Internal\Traversal;
use ZdenekGebauer\Ofn\Internal\Visit;

use function is_float;
use function is_string;

final readonly class Validator
{
    private GeometryRule $geometryRule;

    private MetadataReader $metadataReader;

    private Traversal $traversal;

    /** @param BoundingBox|null $expectedArea positions outside are reported, which reveals swapped coordinates */
    public function __construct(?BoundingBox $expectedArea = null)
    {
        $this->geometryRule = new GeometryRule($expectedArea);
        $this->metadataReader = new MetadataReader();
        $this->traversal = new Traversal($this->metadataReader);
    }

    /**
     * @throws \LogicException class of an entity has invalid attributes
     *
     * @return list<Violation>
     */
    public function validate(Thing $entity): array
    {
        return $this->check($entity, '');
    }

    /**
     * @param iterable<Thing> $entities
     *
     * @throws \LogicException class of an entity has invalid attributes
     *
     * @return list<Violation>
     */
    public function validateList(iterable $entities): array
    {
        $violations = [];
        $index = 0;
        foreach ($entities as $entity) {
            array_push($violations, ...$this->check($entity, '/' . $index));
            $index++;
        }

        return $violations;
    }

    /**
     * @throws \LogicException
     *
     * @return list<Violation>
     */
    private function check(Thing $entity, string $path): array
    {
        $metadata = $this->metadataReader->read($entity::class);
        $violations = [];
        array_push($violations, ...RequiredRule::checkRecommended($entity, $metadata, $path));
        foreach ($this->traversal->walk($entity, $path) as $visit) {
            array_push($violations, ...$this->checkVisit($visit));
        }

        return $violations;
    }

    /** @return list<Violation> */
    private function checkFloat(float $value, string $path): array
    {
        return is_finite($value)
            ? []
            : [Violation::error(ViolationCode::INVALID_NUMBER, $path, 'Value is not a finite number')];
    }

    /**
     * @throws \LogicException
     *
     * @return \Generator<int, Violation>
     */
    private function checkObject(OfnObject $object, string $path): \Generator
    {
        yield from RequiredRule::check($object, $this->metadataReader->read($object::class), $path);
        if ($object instanceof Interval) {
            yield from TimeRule::checkInterval($object, $path);
        }

        if ($object instanceof Notice) {
            yield from TimeRule::checkNotice($object, $path);
        }

        if ($object instanceof TimeOfDay) {
            yield from TimeRule::checkTimeOfDay($object, $path);
        }
    }

    /** @return iterable<int, Violation> */
    private function checkString(string $value, Visit $visit): iterable
    {
        return $visit->property instanceof PropertyMetadata
            ? StringRule::check($value, $visit->property->attribute, $visit->path)
            : [];
    }

    /**
     * @throws \LogicException
     *
     * @return iterable<int, Violation>
     */
    private function checkVisit(Visit $visit): iterable
    {
        $value = $visit->value;
        $path = $visit->path;

        return match (true) {
            $value instanceof OfnObject => $this->checkObject($value, $path),
            $value instanceof Text => TextRule::check($value, $path),
            $value instanceof Moment => TimeRule::checkMoment($value, $path),
            $value instanceof Geometry => $this->geometryRule->check($value, $path),
            is_string($value) => $this->checkString($value, $visit),
            is_float($value) => $this->checkFloat($value, $path),
            default => [],
        };
    }
}
