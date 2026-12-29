<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Internal\Normalizer;

final readonly class JsonLdGenerator
{
    private Normalizer $normalizer;

    public function __construct()
    {
        $this->normalizer = new Normalizer();
    }

    /**
     * @throws \JsonException value cannot be written to JSON, e.g. text is not in UTF-8
     * @throws \LogicException class of the entity has no context or type
     */
    public function generate(Thing $entity): string
    {
        return json_encode(
            $this->normalizer->normalizeRoot($entity),
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE,
        );
    }

    /**
     * @param iterable<Thing> $entities
     *
     * @throws \JsonException
     * @throws \LogicException
     */
    public function generateList(iterable $entities): string
    {
        return implode('', iterator_to_array($this->streamList($entities)));
    }

    /**
     * Yields parts of the document one entity at a time, so memory does not grow with their number
     *
     * @param iterable<Thing> $entities
     *
     * @throws \JsonException
     * @throws \LogicException
     *
     * @return \Generator<int, string>
     */
    public function streamList(iterable $entities): \Generator
    {
        $separator = '[';
        foreach ($entities as $entity) {
            yield $separator . $this->generate($entity);
            $separator = ",\n";
        }

        yield $separator === '[' ? '[]' : ']';
    }
}
