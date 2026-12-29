<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Attribute;

/**
 * Keys which the standard requires, added to those required by parent classes
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Required
{
    /** @var list<string> */
    public array $names;

    public function __construct(string ...$names)
    {
        $this->names = array_values($names);
    }
}
