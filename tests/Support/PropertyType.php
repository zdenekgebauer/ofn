<?php

declare(strict_types=1);

namespace Tests\Support;

use ZdenekGebauer\Ofn\Agent;
use ZdenekGebauer\Ofn\ForeignOrganization;
use ZdenekGebauer\Ofn\Internal\PropertyMetadata;
use ZdenekGebauer\Ofn\Organization;
use ZdenekGebauer\Ofn\Person;
use ZdenekGebauer\Ofn\PublicAuthority;

final readonly class PropertyType
{
    // entities without their own type
    private const array SUBCLASSES = [
        Agent::class => [Person::class, Organization::class, ForeignOrganization::class, PublicAuthority::class],
    ];

    /** @param non-empty-list<string> $names scalar types or names of concrete classes */
    private function __construct(
        public bool $isList,
        public array $names,
    ) {
    }

    public static function of(PropertyMetadata $property): self
    {
        $names = array_diff(explode('|', ltrim((string)$property->reflection->getType(), '?')), ['null']);
        $isList = $names === ['array'];
        if ($isList) {
            preg_match('~@var list<(\w+)>~', (string)$property->reflection->getDocComment(), $match);
            $names = [$match[1] ?? throw new \UnexpectedValueException($property->attribute->name . ' has no type')];
            $class = 'ZdenekGebauer\Ofn\\' . $names[0];
            $names = class_exists($class) ? [$class] : $names;
        }

        sort($names);
        $concrete = [];
        foreach ($names as $name) {
            array_push($concrete, ...self::SUBCLASSES[$name] ?? [$name]);
        }

        return new self($isList, $concrete === [] ? throw new \UnexpectedValueException('No type') : $concrete);
    }
}
