<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\RequiredAny;
use ZdenekGebauer\Ofn\Attribute\Type;

/**
 * Local time or its range, times are in the format HH:MM:SS
 */
#[Type('Časová doba')]
#[RequiredAny('čas', 'od')]
#[RequiredAny('čas', 'do')]
final readonly class TimeOfDay implements OfnObject
{
    private const string PATTERN = '^([01][0-9]|2[0-3]):[0-5][0-9]:[0-5][0-9]$';

    private function __construct(
        #[Property('čas', self::PATTERN)]
        public ?string $time,
        #[Property('od', self::PATTERN)]
        public ?string $start,
        #[Property('do', self::PATTERN)]
        public ?string $end,
    ) {
    }

    public static function at(string $time): self
    {
        return new self($time, null, null);
    }

    public static function between(string $start, string $end): self
    {
        return new self(null, $start, $end);
    }
}
