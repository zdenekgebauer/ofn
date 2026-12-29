<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Internal;

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Errors\ValidationError;
use ZdenekGebauer\Ofn\Violation;
use ZdenekGebauer\Ofn\ViolationCode;

use function count;
use function in_array;

/**
 * @internal
 */
final class SchemaErrors
{
    /** @return list<Violation> */
    public static function toViolations(ValidationError $error, string $path): array
    {
        $formatter = new ErrorFormatter();
        $violations = [];
        foreach (self::relevant($error) as $relevant) {
            $violations[] = Violation::error(
                ViolationCode::SCHEMA,
                $path . self::pointer($relevant),
                $formatter->formatErrorMessage($relevant),
            );
        }

        return array_values(array_unique($violations, SORT_REGULAR));
    }

    /**
     * Alternatives for another type of object are left out, their errors would only hide the real one
     *
     * @return array<int, ValidationError>
     */
    private static function alternatives(ValidationError $error): array
    {
        $sameType = array_filter(
            self::subErrors($error),
            static fn(ValidationError $branch): bool => !in_array(
                self::pointer($error) . '/typ',
                array_map(self::pointer(...), self::relevant($branch)),
                true,
            ),
        );

        return $sameType === [] ? self::subErrors($error) : $sameType;
    }

    private static function pointer(ValidationError $error): string
    {
        return implode('', array_map(
            static fn(int|string $key): string => '/' . str_replace(['~', '/'], ['~0', '~1'], (string)$key),
            $error->data()->fullPath(),
        ));
    }

    /** @return array<int, ValidationError> */
    private static function relevant(ValidationError $error): array
    {
        if (self::subErrors($error) === []) {
            return [$error];
        }

        if (!in_array($error->keyword(), ['anyOf', 'oneOf'], true)) {
            return array_merge(...array_map(self::relevant(...), self::subErrors($error)));
        }

        $alternatives = self::alternatives($error);
        $errors = array_merge(...array_map(self::relevant(...), $alternatives));
        if (count($alternatives) === 1) {
            return $errors;
        }

        $depth = count($error->data()->fullPath());
        $deeper = array_filter(
            $errors,
            static fn(ValidationError $nested): bool => count($nested->data()->fullPath()) > $depth,
        );

        return $deeper === [] ? [$error] : $deeper;
    }

    /** @return array<int, ValidationError> */
    private static function subErrors(ValidationError $error): array
    {
        /** @var array<int, ValidationError> $errors */
        $errors = $error->subErrors();

        return $errors;
    }
}
