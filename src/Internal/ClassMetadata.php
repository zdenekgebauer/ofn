<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Internal;

use ZdenekGebauer\Ofn\Attribute\Context;

/**
 * @internal
 */
final readonly class ClassMetadata
{
    /**
     * @param non-empty-list<string> $types
     * @param array<string, PropertyMetadata> $properties by key in the document
     * @param list<string> $required
     * @param list<list<string>> $requiredAny
     */
    public function __construct(
        public array $types,
        public ?Context $context,
        public array $properties,
        public array $required,
        public array $requiredAny,
    ) {
    }
}
