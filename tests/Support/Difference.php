<?php

declare(strict_types=1);

namespace Tests\Support;

final class Difference
{
    /**
     * @param array<mixed> $expected
     * @param array<mixed> $actual
     * @return list<string> paths of different values
     */
    public static function find(array $expected, array $actual, string $path = ''): array
    {
        $differences = [];
        foreach ($expected + $actual as $key => $value) {
            $child = $path . '/' . $key;
            if (!array_key_exists($key, $actual)) {
                $differences[] = 'missing ' . $child;
            } elseif (!array_key_exists($key, $expected)) {
                $differences[] = 'added ' . $child;
            } elseif (is_array($value) && is_array($actual[$key])) {
                array_push($differences, ...self::find($value, $actual[$key], $child));
            } elseif ($value !== $actual[$key] && (!is_float($value) || $value !== self::float($actual[$key]))) {
                $differences[] = 'changed ' . $child;
            }
        }

        return $differences;
    }

    // 23.0 is written as 23
    private static function float(mixed $value): mixed
    {
        return is_int($value) ? (float)$value : $value;
    }
}
