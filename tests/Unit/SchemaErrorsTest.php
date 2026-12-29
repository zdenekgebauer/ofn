<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Opis\JsonSchema\Errors\ValidationError;
use Opis\JsonSchema\Validator as OpisValidator;
use Tests\Support\UnitTester;
use ZdenekGebauer\Ofn\Internal\SchemaErrors;

class SchemaErrorsTest extends Unit
{
    protected UnitTester $tester;

    /** @return array<string, array{string, string, list<string>}> */
    public static function provideErrors(): array
    {
        $number = '{"type":"number"}';
        $alternatives = '{"anyOf":['
            . '{"properties":{"typ":{"const":"A"},"a":' . $number . ',"c":' . $number . '}},'
            . '{"properties":{"typ":{"const":"B"},"b":' . $number . '}}]}';

        return [
            'alternative of the same type' => [$alternatives, '{"typ":"A","a":"","b":"","c":""}', ['/a', '/c']],
            'nested alternative of the same type' => [
                '{"properties":{"x":' . $alternatives . '}}',
                '{"x":{"typ":"B","a":"","b":""}}',
                ['/x/b'],
            ],
            'no alternative of the same type' => [$alternatives, '{"typ":"C","a":1}', ['/typ']],
            'errors of the object itself' => [
                '{"required":["a"],"minProperties":1}',
                '{}',
                ['', ''],
            ],
            'same place, different reasons' => [
                '{"properties":{"a":{"minLength":3,"pattern":"^b"}}}',
                '{"a":"a"}',
                ['/a', '/a'],
            ],
            'same place, same reason' => [
                '{"anyOf":[{"properties":{"a":{"minLength":3}}},'
                    . '{"properties":{"a":{"minLength":3},"b":' . $number . '}}]}',
                '{"a":"a","b":"a"}',
                ['/a', '/b'],
            ],
            'special characters in keys' => [
                '{"properties":{"a/b~c":' . $number . '}}',
                '{"a/b~c":""}',
                ['/a~1b~0c'],
            ],
        ];
    }

    public function testMessageComesFromAlternativeOfTheSameType(): void
    {
        $schema = '{"anyOf":[{"properties":{"typ":{"const":"A"}},"required":["a"]},'
            . '{"properties":{"typ":{"const":"B"}}}]}';
        $error = new OpisValidator(null, 100, false)->validate(json_decode('{"typ":"A"}'), $schema)->error();
        $this->tester->assertInstanceOf(ValidationError::class, $error);
        $this->tester->assertSame(
            ['The required properties (a) are missing'],
            array_map(
                static fn(Violation $violation): string => $violation->message,
                SchemaErrors::toViolations($error, ''),
            ),
        );
    }

    /** @param list<string> $expected */
    #[DataProvider('provideErrors')]
    public function testPaths(string $schema, string $document, array $expected): void
    {
        $error = new OpisValidator(null, 100, false)->validate(json_decode($document), $schema)->error();
        $this->tester->assertInstanceOf(ValidationError::class, $error);
        $this->tester->assertSame(
            array_map(static fn(string $path): string => '/0' . $path, $expected),
            array_map(
                static fn(Violation $violation): string => $violation->path,
                SchemaErrors::toViolations($error, '/0'),
            ),
        );
    }
}
