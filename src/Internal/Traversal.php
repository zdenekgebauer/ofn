<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Internal;

use ZdenekGebauer\Ofn\OfnObject;

use function is_array;

/**
 * @internal
 */
final readonly class Traversal
{
    public function __construct(
        private MetadataReader $metadataReader,
    ) {
    }

    /**
     * @throws \LogicException
     *
     * @return \Generator<int, Visit> the object, then its values in the order of the document
     */
    public function walk(OfnObject $object, string $path): \Generator
    {
        yield from $this->visit($object, $path, null, []);
    }

    /**
     * @param list<OfnObject> $parents
     *
     * @throws \LogicException
     *
     * @return \Generator<int, Visit>
     */
    private function visit(mixed $value, string $path, ?PropertyMetadata $property, array $parents): \Generator
    {
        if (is_array($value)) {
            foreach (array_values(Values::nonEmpty($value)) as $index => $item) {
                yield from $this->visit($item, $path . '/' . $index, $property, $parents);
            }

            return;
        }

        yield new Visit($value, $path, $property);
        if (!$value instanceof OfnObject) {
            return;
        }

        $parents = Values::nest($value, $parents);
        foreach ($this->metadataReader->read($value::class)->properties as $name => $child) {
            $childValue = $child->value($value);
            if ($childValue !== null) {
                yield from $this->visit($childValue, $path . '/' . $name, $child, $parents);
            }
        }
    }
}
