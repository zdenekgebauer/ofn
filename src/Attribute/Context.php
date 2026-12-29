<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Attribute;

/**
 * Makes the entity usable as the root of a document
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class Context
{
    /**
     * @param string $url address of the JSON-LD context
     * @param string|null $schema address of the JSON schema of a single entity, needed only by SchemaValidator
     */
    public function __construct(
        public string $url,
        public ?string $schema = null,
    ) {
    }
}
