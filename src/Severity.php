<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

enum Severity: string
{
    case ERROR = 'error';
    case WARNING = 'warning';
}
