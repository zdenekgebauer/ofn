<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Internal;

use ZdenekGebauer\Ofn\OfnObject;
use ZdenekGebauer\Ofn\Text;

use function in_array;

/**
 * @internal
 */
final class Values
{
    public static function isEmpty(mixed $value): bool
    {
        return $value === null
            || $value === ''
            || ($value instanceof Text && self::translations($value) === []);
    }

    /**
     * @param list<OfnObject> $parents objects around the object
     *
     * @throws \LogicException object contains itself, e.g. events refer to each other
     *
     * @return list<OfnObject>
     */
    public static function nest(OfnObject $object, array $parents): array
    {
        if (in_array($object, $parents, true)) {
            throw new \LogicException(sprintf('Object of class %s contains itself', $object::class));
        }

        return [...$parents, $object];
    }

    /**
     * @param array<mixed> $list
     * @return array<mixed> items with their original keys
     */
    public static function nonEmpty(array $list): array
    {
        return array_filter($list, static fn(mixed $item): bool => !self::isEmpty($item));
    }

    /** @return array<int|string, string> numeric codes are converted to integers by PHP */
    public static function translations(Text $text): array
    {
        return array_filter($text->values, static fn(string $value): bool => $value !== '');
    }
}
