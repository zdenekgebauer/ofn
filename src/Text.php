<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

final readonly class Text
{
    /** @param array<int|string, string> $values text by language code (BCP 47) */
    public function __construct(
        public array $values,
    ) {
    }

    public static function cs(string $value): self
    {
        return new self([
            'cs' => $value,
        ]);
    }
}
