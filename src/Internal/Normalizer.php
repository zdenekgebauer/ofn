<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Internal;

use ZdenekGebauer\Ofn\Geometry\Geometry;
use ZdenekGebauer\Ofn\Moment;
use ZdenekGebauer\Ofn\OfnObject;
use ZdenekGebauer\Ofn\Text;

use function is_array;
use function is_bool;
use function is_float;
use function is_int;
use function is_string;

/**
 * Converts entities to data ready for json_encode()
 *
 * @internal
 */
final readonly class Normalizer
{
    public function __construct(
        private MetadataReader $metadataReader = new MetadataReader(),
    ) {
    }

    /**
     * @param list<OfnObject> $parents
     *
     * @throws \LogicException
     *
     * @return array<string, mixed>
     */
    public function normalize(OfnObject $object, array $parents = []): array
    {
        $parents = Values::nest($object, $parents);
        $metadata = $this->metadataReader->read($object::class);
        $data = [
            'typ' => isset($metadata->types[1]) ? $metadata->types : $metadata->types[0],
        ];
        foreach ($metadata->properties as $name => $property) {
            $value = $this->value($property->value($object), $parents);
            if ($value !== null && ($value !== [] || in_array($name, $metadata->required, true))) {
                $data[$name] = $value;
            }
        }

        return $data;
    }

    /**
     * @throws \LogicException
     *
     * @return array<string, mixed>
     */
    public function normalizeRoot(OfnObject $object): array
    {
        $context = $this->metadataReader->read($object::class)->context
            ?? throw new \LogicException(sprintf('Class %s cannot be a root, it has no context', $object::class));

        return [
            '@context' => $context->url,
        ] + $this->normalize($object);
    }

    /** @return array<string, bool|string> */
    private function moment(Moment $moment): array
    {
        return [
            'typ' => 'Časový okamžik',
        ] + match (true) {
            !$moment->value instanceof \DateTimeImmutable => [
                'nespecifikovaný' => true,
            ],
            $moment->hasTime => [
                'datum_a_čas' => $moment->value->format(DATE_RFC3339),
            ],
            default => [
                'datum' => $moment->value->format('Y-m-d'),
            ],
        };
    }

    /**
     * @param list<OfnObject> $parents
     *
     * @throws \LogicException
     */
    private function value(mixed $value, array $parents): mixed
    {
        return match (true) {
            $value === null, is_bool($value), is_float($value), is_int($value), is_string($value) => $value,
            is_array($value) => array_values(array_map(
                fn(mixed $item): mixed => $this->value($item, $parents),
                Values::nonEmpty($value),
            )),
            $value instanceof OfnObject => $this->normalize($value, $parents),
            $value instanceof Text => (object)Values::translations($value),
            $value instanceof Moment => $this->moment($value),
            $value instanceof Geometry => $value->toGeoJson(),
            $value instanceof \BackedEnum => $value->value,
            default => throw new \LogicException('Unsupported type of value: ' . get_debug_type($value)),
        };
    }
}
