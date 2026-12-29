<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Internal\Rule;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Violation;
use ZdenekGebauer\Ofn\ViolationCode;

/**
 * @internal
 */
final class StringRule
{
    private const string HTTP = '~^https?://(?:[^/?#@]+@)?(?:\[[0-9a-f:.]+\]|[^/?#@:\[\]]+)(?::\d+)?(?:[/?#]|$)~iuD';

    private const string IRI = '~^[a-z][a-z0-9+.-]*:(?:%[0-9a-f]{2}|[^\s\p{C}<>"{}|\\\\^`%])+$~iuD';

    /** @return \Generator<int, Violation> */
    public static function check(string $value, Property $property, string $path): \Generator
    {
        if (!self::isUtf8($value)) {
            yield Violation::error(ViolationCode::INVALID_ENCODING, $path, 'Value is not valid UTF-8');

            return;
        }

        if ($property->pattern !== null && !self::matches($property->pattern, $value)) {
            yield Violation::error(
                ViolationCode::INVALID_FORMAT,
                $path,
                sprintf('Value "%s" does not match pattern %s', $value, $property->pattern),
            );
        } elseif ($property->iri && !self::isIri($value)) {
            yield Violation::error(
                ViolationCode::INVALID_IRI,
                $path,
                sprintf('Value "%s" is not an absolute IRI', $value),
            );
        }
    }

    public static function isUtf8(string $value): bool
    {
        return preg_match('//u', $value) === 1;
    }

    private static function isIri(string $value): bool
    {
        return preg_match(self::IRI, $value) === 1
            && (preg_match('~^https?:~i', $value) !== 1 || preg_match(self::HTTP, $value) === 1);
    }

    private static function matches(string $pattern, string $value): bool
    {
        return preg_match('~' . str_replace('~', '\~', $pattern) . '~uD', $value) === 1;
    }
}
