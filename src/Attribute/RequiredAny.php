<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Attribute;

/**
 * Keys of which the standard requires at least one
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class RequiredAny
{
    /** @var list<string> */
    public array $names;

    public function __construct(string ...$names)
    {
        $this->names = array_values($names);
    }
}
