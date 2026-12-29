<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Internal;

use ZdenekGebauer\Ofn\Attribute\Property;

/**
 * @internal
 */
final readonly class PropertyMetadata
{
    public function __construct(
        public Property $attribute,
        public \ReflectionProperty $reflection,
    ) {
    }

    /** Null for a missing value, including an empty string and a text without any translation */
    public function value(object $object): mixed
    {
        if (!$this->reflection->isInitialized($object)) {
            return null;
        }

        $value = $this->reflection->getValue($object);

        return Values::isEmpty($value) ? null : $value;
    }
}
