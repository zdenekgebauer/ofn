<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Internal;

/**
 * Value found in an entity, without empty ones
 *
 * @internal
 */
final readonly class Visit
{
    /** @param PropertyMetadata|null $property null for the root entity */
    public function __construct(
        public mixed $value,
        public string $path,
        public ?PropertyMetadata $property,
    ) {
    }
}
