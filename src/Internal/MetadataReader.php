<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Internal;

use ZdenekGebauer\Ofn\Attribute\Context;
use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Required;
use ZdenekGebauer\Ofn\Attribute\RequiredAny;
use ZdenekGebauer\Ofn\Attribute\Type;

/**
 * @internal
 */
final class MetadataReader
{
    /** @var array<class-string, ClassMetadata> */
    private array $cache = [];

    /**
     * @param class-string $class
     *
     * @throws \LogicException
     */
    public function read(string $class): ClassMetadata
    {
        return $this->cache[$class] ??= $this->create(new \ReflectionClass($class));
    }

    /**
     * @template T of object
     *
     * @param \ReflectionClass<object> $class
     * @param class-string<T> $attribute
     * @return list<T>
     */
    private function attributes(\ReflectionClass $class, string $attribute): array
    {
        return array_map(
            static fn(\ReflectionAttribute $reflection): object => $reflection->newInstance(),
            $class->getAttributes($attribute),
        );
    }

    /**
     * @param \ReflectionClass<object> $class
     *
     * @throws \LogicException
     */
    private function create(\ReflectionClass $class): ClassMetadata
    {
        $types = [];
        $context = null;
        $properties = [];
        $required = [];
        $requiredAny = [];
        foreach ($this->hierarchy($class) as $level) {
            $types = $this->attributes($level, Type::class)[0]->names ?? $types;
            $context = $this->attributes($level, Context::class)[0] ?? $context;
            $properties = array_merge($properties, $this->properties($level));
            foreach ($this->attributes($level, Required::class) as $attribute) {
                array_push($required, ...$attribute->names);
            }

            foreach ($this->attributes($level, RequiredAny::class) as $attribute) {
                $requiredAny[] = $attribute->names;
            }
        }

        if ($types === []) {
            throw new \LogicException(sprintf('Class %s has no attribute %s', $class->name, Type::class));
        }

        $unknown = array_diff(array_merge($required, ...$requiredAny), array_keys($properties));
        if ($unknown !== []) {
            throw new \LogicException(
                sprintf('Class %s requires unknown properties: %s', $class->name, implode(', ', $unknown)),
            );
        }

        return new ClassMetadata($types, $context, $properties, array_values(array_unique($required)), $requiredAny);
    }

    /**
     * @param \ReflectionClass<object> $class
     * @return non-empty-list<\ReflectionClass<object>> from the root to the class
     */
    private function hierarchy(\ReflectionClass $class): array
    {
        $levels = [$class];
        while (($class = $class->getParentClass()) !== false) {
            array_unshift($levels, $class);
        }

        return $levels;
    }

    /**
     * @param \ReflectionClass<object> $class
     * @return array<string, PropertyMetadata>
     */
    private function properties(\ReflectionClass $class): array
    {
        $properties = [];
        foreach ($class->getProperties(\ReflectionProperty::IS_PUBLIC) as $reflection) {
            $attribute = $reflection->getAttributes(Property::class)[0] ?? null;
            if ($attribute !== null && $reflection->class === $class->name) {
                $property = $attribute->newInstance();
                $properties[$property->name] = new PropertyMetadata($property, $reflection);
            }
        }

        return $properties;
    }
}
