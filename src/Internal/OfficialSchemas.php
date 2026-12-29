<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Internal;

use Opis\JsonSchema\Errors\ValidationError;
use Opis\JsonSchema\Uri;
use Opis\JsonSchema\Validator;
use ZdenekGebauer\Ofn\Violation;

use function is_array;
use function is_object;
use function is_string;

/**
 * Official JSON schemas in a local directory
 *
 * @internal
 */
final readonly class OfficialSchemas
{
    private const int MAX_ERRORS = 100;

    private Validator $validator;

    /** @throws \RuntimeException package opis/json-schema is not installed */
    public function __construct(
        private string $directory,
    ) {
        if (!class_exists(Validator::class)) {
            throw new \RuntimeException('Install package opis/json-schema to check documents against schemas');
        }

        $this->validator = new Validator(null, self::MAX_ERRORS, false);
        $this->validator->resolver()?->registerProtocol('https', $this->load(...));
    }

    /**
     * @throws \RuntimeException
     *
     * @return list<Violation>
     */
    public function check(mixed $data, string $schema, string $path): array
    {
        $error = $this->validator->validate($data, OfnFiles::encode($schema))->error();

        return $error instanceof ValidationError ? SchemaErrors::toViolations($error, $path) : [];
    }

    /** Encodes $id and $ref, opis/json-schema refuses characters outside ASCII */
    private function encodeUris(object $schema): \stdClass
    {
        $encoded = new \stdClass();
        foreach (get_object_vars($schema) as $key => $value) {
            $encoded->{$key} = match (true) {
                ($key === '$id' || $key === '$ref') && is_string($value) => OfnFiles::encode($value),
                is_object($value) => $this->encodeUris($value),
                is_array($value) => array_map(
                    fn(mixed $item): mixed => is_object($item) ? $this->encodeUris($item) : $item,
                    $value,
                ),
                default => $value,
            };
        }

        return $encoded;
    }

    /** @throws \RuntimeException */
    private function load(Uri $uri): \stdClass
    {
        $url = OfnFiles::substitute((string)$uri);
        $file = $this->directory . '/' . OfnFiles::relativePath($url);
        $content = is_file($file) ? file_get_contents($file) : false;
        if ($content === false) {
            throw new \RuntimeException(sprintf('Schema %s is missing in directory %s', $url, $this->directory));
        }

        $schema = json_decode($content);
        if (!is_object($schema)) {
            throw new \RuntimeException(sprintf('Schema %s is not valid', $url));
        }

        return $this->encodeUris($schema);
    }
}
