<?php

declare(strict_types=1);

namespace Tests\Support;

use ZdenekGebauer\Ofn\Geometry\Geometry;
use ZdenekGebauer\Ofn\Geometry\GeometryFactory;
use ZdenekGebauer\Ofn\Internal\MetadataReader;
use ZdenekGebauer\Ofn\Internal\PropertyMetadata;
use ZdenekGebauer\Ofn\Moment;
use ZdenekGebauer\Ofn\OfnObject;
use ZdenekGebauer\Ofn\Text;

/**
 * Fills entities with data of official examples, keys unknown to an entity are ignored
 */
final readonly class Hydrator
{
    public function __construct(
        private MetadataReader $metadataReader = new MetadataReader(),
    ) {
    }

    /**
     * @template T of OfnObject
     *
     * @param class-string<T> $class
     * @param array<mixed> $data
     * @return T
     */
    public function create(string $class, array $data): OfnObject
    {
        $object = new \ReflectionClass($class)->newInstanceWithoutConstructor();
        foreach ($this->metadataReader->read($class)->properties as $name => $property) {
            if (isset($data[$name])) {
                $property->reflection->setValue($object, $this->convert($data[$name], $property));
            } elseif (!$property->reflection->isInitialized($object)) {
                $property->reflection->setValue($object, null);
            }
        }

        return $object;
    }

    private function convert(mixed $value, PropertyMetadata $property): mixed
    {
        $type = PropertyType::of($property);
        if (!$type->isList) {
            return $this->convertItem($value, $type->names);
        }

        $items = is_array($value) && array_is_list($value) ? $value : [$value];

        return array_map(fn(mixed $item): mixed => $this->convertItem($item, $type->names), $items);
    }

    /** @param list<string> $names */
    private function convertItem(mixed $value, array $names): mixed
    {
        $name = $names[0] ?? '';
        if (!is_array($value)) {
            return is_a($name, \BackedEnum::class, true) && is_string($value) ? $name::from($value) : $value;
        }

        return match ($name) {
            Text::class => new Text(array_map(strval(...), array_filter($value, is_string(...)))),
            Moment::class => $this->moment($value),
            Geometry::class => GeometryFactory::fromGeoJson($value),
            default => $this->object($value, $names),
        };
    }

    /** @param array<mixed> $data */
    private function moment(array $data): Moment
    {
        $date = $data['datum'] ?? null;
        $dateTime = $data['datum_a_čas'] ?? null;

        return match (true) {
            is_string($dateTime) => Moment::dateTime(new \DateTimeImmutable($dateTime)),
            is_string($date) => Moment::date(new \DateTimeImmutable($date)),
            default => Moment::unspecified(),
        };
    }

    /**
     * @param array<mixed> $data
     * @param list<string> $names
     */
    private function object(array $data, array $names): OfnObject
    {
        $classes = array_values(array_filter(
            $names,
            static fn(string $name): bool => is_subclass_of($name, OfnObject::class),
        ));
        foreach ($classes as $class) {
            if ($this->metadataReader->read($class)->types === (array)($data['typ'] ?? [])) {
                return $this->create($class, $data);
            }
        }

        return $this->create($classes[0] ?? throw new \UnexpectedValueException(implode('|', $names)), $data);
    }
}
