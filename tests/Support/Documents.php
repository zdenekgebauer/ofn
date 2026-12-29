<?php

declare(strict_types=1);

namespace Tests\Support;

use PHPUnit\Framework\Assert;
use ZdenekGebauer\Ofn\JsonLdGenerator;
use ZdenekGebauer\Ofn\SchemaValidator;
use ZdenekGebauer\Ofn\Thing;

final class Documents
{
    // build/jsonld/check.mjs converts these documents to RDF
    private const string DIRECTORY = __DIR__ . '/../_output/documents';

    private static ?SchemaValidator $schemaValidator = null;

    /**
     * Generates a document, checks it by the official schema and keeps it for conversion to RDF
     *
     * @return array<mixed>
     */
    public static function generate(string $name, Thing $entity): array
    {
        $document = new JsonLdGenerator()->generate($entity);
        self::$schemaValidator ??= new SchemaValidator(Official::DIRECTORY);
        Assert::assertEquals([], self::$schemaValidator->validate($document, $entity::class));
        self::save($name, $document);

        $data = json_decode($document, true);

        return is_array($data) ? $data : throw new \UnexpectedValueException($name);
    }

    public static function save(string $name, string $document): void
    {
        if (!is_dir(self::DIRECTORY)) {
            mkdir(self::DIRECTORY);
        }

        file_put_contents(self::DIRECTORY . '/' . $name . '.jsonld', $document);
    }
}
