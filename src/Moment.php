<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

final readonly class Moment
{
    private function __construct(
        public ?\DateTimeImmutable $value,
        public bool $hasTime,
    ) {
    }

    public static function date(\DateTimeInterface $date): self
    {
        return new self(\DateTimeImmutable::createFromInterface($date), false);
    }

    public static function dateTime(\DateTimeInterface $dateTime): self
    {
        return new self(\DateTimeImmutable::createFromInterface($dateTime), true);
    }

    /** Compares only dates when one of the moments has no time, an unspecified moment is never before another */
    public function isBefore(self $other): bool
    {
        if (!$this->value instanceof \DateTimeImmutable || !$other->value instanceof \DateTimeImmutable) {
            return false;
        }

        if ($this->hasTime && $other->hasTime) {
            return $this->value < $other->value;
        }

        return $this->value->format('Y-m-d') < $other->value->format('Y-m-d');
    }

    public static function unspecified(): self
    {
        return new self(null, false);
    }
}
