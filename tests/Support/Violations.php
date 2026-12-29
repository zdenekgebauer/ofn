<?php

declare(strict_types=1);

namespace Tests\Support;

use ZdenekGebauer\Ofn\Thing;
use ZdenekGebauer\Ofn\Validator;
use ZdenekGebauer\Ofn\Violation;

final class Violations
{
    /** @return list<string> severity, code and path */
    public static function of(Thing $entity): array
    {
        return array_map(
            static fn(Violation $violation): string => $violation->severity->value . ' ' . $violation->code->value
                . ' ' . $violation->path,
            new Validator()->validate($entity),
        );
    }
}
