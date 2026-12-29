<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Internal\MetadataReader;
use ZdenekGebauer\Ofn\Internal\OfficialSchemas;

use function is_array;

/**
 * Checks generated documents against the official JSON schemas, needs package opis/json-schema
 */
final readonly class SchemaValidator
{
    private MetadataReader $metadataReader;

    private OfficialSchemas $schemas;

    /**
     * @param string $directory official files downloaded by bin/update-ofn.php
     *
     * @throws \RuntimeException package opis/json-schema is not installed
     */
    public function __construct(
        string $directory,
    ) {
        $this->metadataReader = new MetadataReader();
        $this->schemas = new OfficialSchemas($directory);
    }

    /**
     * Items of a list are checked one by one, because official schemas of lists do not check all of them
     *
     * @param string $document output of JsonLdGenerator
     * @param class-string<Thing> $entityClass class of the root entity or of the items
     *
     * @throws \JsonException document is not a valid JSON
     * @throws \LogicException class has no schema
     * @throws \RuntimeException schema is missing in the directory
     *
     * @return list<Violation>
     */
    public function validate(string $document, string $entityClass): array
    {
        $schema = $this->metadataReader->read($entityClass)->context->schema
            ?? throw new \LogicException(sprintf('Class %s has no schema', $entityClass));
        $data = json_decode($document, false, flags: JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            return $this->schemas->check($data, $schema, '');
        }

        $violations = [];
        foreach ($data as $index => $item) {
            array_push($violations, ...$this->schemas->check($item, $schema, '/' . $index));
        }

        return $violations;
    }
}
