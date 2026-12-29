<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Attribute;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
final readonly class Property
{
    /**
     * @param string $name key in the document
     * @param string|null $pattern regular expression without delimiters, as in the official schema
     * @param bool $iri whether the value has to be an absolute IRI
     */
    public function __construct(
        public string $name,
        public ?string $pattern = null,
        public bool $iri = false,
    ) {
    }
}
