<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Attribute;

/**
 * Value of the key "typ", inherited by child classes without their own type
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Type
{
    /** @var list<string> */
    public array $names;

    public function __construct(string ...$names)
    {
        $this->names = array_values($names);
    }
}
