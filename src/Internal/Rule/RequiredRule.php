<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Internal\Rule;

use ZdenekGebauer\Ofn\Internal\ClassMetadata;
use ZdenekGebauer\Ofn\OfnObject;
use ZdenekGebauer\Ofn\Violation;
use ZdenekGebauer\Ofn\ViolationCode;

use function in_array;

/**
 * @internal
 */
final class RequiredRule
{
    private const array RECOMMENDED = ['iri', 'název'];

    /** @return \Generator<int, Violation> */
    public static function check(OfnObject $object, ClassMetadata $metadata, string $path): \Generator
    {
        foreach ($metadata->required as $name) {
            if (self::isMissing($object, $metadata, $name)) {
                yield Violation::error(
                    ViolationCode::MISSING_REQUIRED,
                    $path . '/' . $name,
                    sprintf('Property "%s" is required', $name),
                );
            }
        }

        foreach ($metadata->requiredAny as $names) {
            if (array_all($names, static fn(string $name): bool => self::isMissing($object, $metadata, $name))) {
                yield Violation::error(
                    ViolationCode::MISSING_REQUIRED_ANY,
                    $path,
                    sprintf('At least one of properties "%s" is required', implode('", "', $names)),
                );
            }
        }
    }

    /** @return \Generator<int, Violation> */
    public static function checkRecommended(OfnObject $object, ClassMetadata $metadata, string $path): \Generator
    {
        foreach (self::RECOMMENDED as $name) {
            if (!in_array($name, $metadata->required, true) && self::isMissing($object, $metadata, $name)) {
                yield Violation::warning(
                    ViolationCode::MISSING_RECOMMENDED,
                    $path . '/' . $name,
                    sprintf('Property "%s" is recommended', $name),
                );
            }
        }
    }

    private static function isMissing(OfnObject $object, ClassMetadata $metadata, string $name): bool
    {
        return $metadata->properties[$name]->value($object) === null;
    }
}
