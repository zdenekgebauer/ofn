<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

final readonly class Violation
{
    /** @param string $path JSON Pointer to the place in the document, e.g. /informace/1/vyvěšení */
    public function __construct(
        public Severity $severity,
        public ViolationCode $code,
        public string $path,
        public string $message,
    ) {
    }

    public static function error(ViolationCode $code, string $path, string $message): self
    {
        return new self(Severity::ERROR, $code, $path, $message);
    }

    public static function warning(ViolationCode $code, string $path, string $message): self
    {
        return new self(Severity::WARNING, $code, $path, $message);
    }
}
