<?php

declare(strict_types=1);

namespace Tests\Support;

use ZdenekGebauer\Ofn\Internal\OfnFiles;

final class Official
{
    public const string DIRECTORY = __DIR__ . '/Data/ofn';

    /** @return array<mixed> */
    public static function read(string $url): array
    {
        $file = self::DIRECTORY . '/' . OfnFiles::relativePath(OfnFiles::substitute($url));
        $data = json_decode((string)file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);

        return is_array($data) ? $data : throw new \UnexpectedValueException($url);
    }
}
