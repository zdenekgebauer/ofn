<?php

declare(strict_types=1);

namespace Tests\Support;

/**
 * Describes objects in official schemas so that they can be compared with entities
 *
 * @phpstan-type Variant array{properties: array<string, list<mixed>>, required: list<string>}
 */
final class SchemaReader
{
    private const string TIME = '^([01][0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]$';

    /**
     * @param list<string> $types values of the key "typ" of the described object
     * @return array{properties: array<string, string>, required: list<string>, requiredAny: list<string>}
     */
    public static function describe(mixed $schema, array $types): array
    {
        $variants = array_values(array_filter(
            self::variants($schema),
            static fn(array $variant): bool => self::sorted(self::variantTypes($variant)) === self::sorted($types),
        ));
        $properties = [];
        $required = [];
        foreach ($variants as $variant) {
            foreach ($variant['properties'] as $name => $schemas) {
                $properties[$name] = self::describeValue(end($schemas));
            }

            $required[] = array_diff($variant['required'], ['@context', 'typ']);
        }

        unset($properties['@context'], $properties['typ']);
        $common = array_intersect(...$required, ...$required);

        return [
            'properties' => $properties,
            'required' => self::sorted($common),
            'requiredAny' => self::sorted(array_diff(array_merge(...$required), $common)),
        ];
    }

    /** @param string $url address of the schema with an optional JSON Pointer in the fragment */
    public static function load(string $url): mixed
    {
        [$file, $pointer] = explode('#', $url . '#');
        $node = Official::read($file);
        foreach (array_filter(explode('/', $pointer), static fn(string $key): bool => $key !== '') as $key) {
            $node = is_array($node) ? $node[$key] ?? null : null;
        }

        return $node;
    }

    /**
     * @param array<string> $values
     * @return list<string>
     */
    public static function sorted(array $values): array
    {
        $values = array_unique($values);
        sort($values);

        return $values;
    }

    /**
     * @param list<Variant> $first
     * @param list<Variant> $second
     * @return list<Variant>
     */
    private static function combine(array $first, array $second): array
    {
        /** @var list<Variant> $combined */
        $combined = [];
        foreach ($first as $left) {
            foreach ($second as $right) {
                /** @var array<string, list<mixed>> $properties */
                $properties = array_merge_recursive($left['properties'], $right['properties']);
                $combined[] = [
                    'properties' => $properties,
                    'required' => array_merge($left['required'], $right['required']),
                ];
            }
        }

        return $combined;
    }

    /** @return list<string> */
    private static function constants(mixed $schema): array
    {
        $constants = [];
        foreach (is_array($schema) ? $schema : [] as $key => $value) {
            array_push($constants, ...($key === 'const' && is_string($value) ? [$value] : self::constants($value)));
        }

        return $constants;
    }

    private static function describeValue(mixed $schema): string
    {
        $schema = is_array($schema) ? $schema : [];
        $reference = $schema['$ref'] ?? '';
        if (is_string($reference) && $reference !== '') {
            return match (true) {
                str_ends_with($reference, '/text.json') => 'text',
                str_ends_with($reference, '/geojson.json') => 'geometry',
                str_ends_with($reference, '/časový-okamžik.json') => 'moment',
                default => self::describeValue(self::load($reference)),
            };
        }

        if (($schema['type'] ?? null) === 'array') {
            return 'list of ' . self::describeValue($schema['items'] ?? null);
        }

        $types = array_merge(...array_map(self::variantTypes(...), self::variants($schema)));
        if ($types !== []) {
            return 'object ' . implode('|', self::sorted($types));
        }

        $pattern = is_string($schema['pattern'] ?? null) ? $schema['pattern'] : '';
        if (($schema['format'] ?? '') === 'time') {
            $pattern = self::TIME;
        }

        if (is_array($schema['enum'] ?? null)) {
            $values = array_map(preg_quote(...), array_filter(
                $schema['enum'],
                is_string(...),
            ));
            $pattern = '^(?:' . implode('|', $values) . ')$';
        }

        $type = is_string($schema['type'] ?? null) ? $schema['type'] : '';

        return trim($type . ' ' . (($schema['format'] ?? '') === 'iri' ? 'iri ' : '') . $pattern);
    }

    /** @return list<Variant> */
    private static function variants(mixed $schema): array
    {
        $schema = is_array($schema) ? $schema : [];
        if (is_string($schema['$ref'] ?? null)) {
            return self::variants(self::load($schema['$ref']));
        }

        $properties = [];
        foreach (is_array($schema['properties'] ?? null) ? $schema['properties'] : [] as $name => $property) {
            $properties[(string)$name] = [$property];
        }

        $required = is_array($schema['required'] ?? null) ? $schema['required'] : [];
        $variants = [[
            'properties' => $properties,
            'required' => array_values(array_filter($required, is_string(...))),
        ]];
        foreach (is_array($schema['allOf'] ?? null) ? $schema['allOf'] : [] as $part) {
            $variants = self::combine($variants, self::variants($part));
        }

        foreach (['anyOf', 'oneOf'] as $keyword) {
            if (is_array($schema[$keyword] ?? null)) {
                $alternatives = array_merge(...array_map(self::variants(...), array_values($schema[$keyword])));
                $variants = self::combine($variants, $alternatives);
            }
        }

        return $variants;
    }

    /**
     * @param Variant $variant
     * @return list<string>
     */
    private static function variantTypes(array $variant): array
    {
        return self::constants($variant['properties']['typ'] ?? []);
    }
}
