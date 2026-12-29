<?php

declare(strict_types=1);

namespace Tests\Support\Entity;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Notice;

/**
 * Official examples show how to extend the standard by a custom key
 */
class ExampleNotice extends Notice
{
    #[Property('odbor')]
    public ?string $department = null;
}
