<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Tests\Support\UnitTester;
use ZdenekGebauer\Ofn\Attribute\Property;
use ZdenekGebauer\Ofn\Attribute\Type;

/**
 * Runs PHP examples from README and docs and compares their output with the following block
 */
class ReadmeTest extends Unit
{
    protected UnitTester $tester;

    /** @return list<array{string, string, string}> */
    public static function provideExamples(): array
    {
        preg_match_all(
            '~^```php\n(.*?)^```$.*?^```(json|text)\n(.*?)^```$~msu',
            self::documentation(),
            $matches,
            PREG_SET_ORDER,
        );

        return array_map(static fn(array $match): array => [$match[1], $match[2], $match[3]], $matches);
    }

    public function testAllExamplesAreFound(): void
    {
        $this->tester->assertCount(substr_count(self::documentation(), '```php'), self::provideExamples());
    }

    #[DataProvider('provideExamples')]
    public function testExample(string $code, string $format, string $expected): void
    {
        $file = (string)tempnam(sys_get_temp_dir(), 'ofn');
        $autoload = var_export(dirname(__DIR__, 2) . '/vendor/autoload.php', true);
        file_put_contents($file, "<?php\nrequire " . $autoload . ";\n" . $code);
        $directory = escapeshellarg(__DIR__ . '/../Support/Data');
        $output = (string)shell_exec('cd ' . $directory . ' && ' . PHP_BINARY . ' ' . escapeshellarg($file) . ' 2>&1');
        unlink($file);

        if ($format === 'json') {
            $this->tester->assertJson($output);
            $this->tester->assertEquals(json_decode($expected, true), json_decode($output, true));
        } else {
            $this->tester->assertSame($expected, $output);
        }
    }

    public function testNames(): void
    {
        $readme = (string)file_get_contents(__DIR__ . '/../../README.md');
        $rows = [];
        foreach ((array)glob(__DIR__ . '/../../src/*.php') as $file) {
            $class = __NAMESPACE__ . '\\' . basename((string)$file, '.php');
            if (class_exists($class) && is_subclass_of($class, OfnObject::class)) {
                $rows[] = $this->describeNames(new \ReflectionClass($class));
            }
        }

        $this->tester->assertStringContainsString("\n|---|---|---|\n" . implode('', $rows) . "\n", $readme);
    }

    /** @param \ReflectionClass<covariant object> $class */
    private function describeNames(\ReflectionClass $class): string
    {
        $names = [];
        foreach ($class->getProperties() as $property) {
            $attribute = $property->getAttributes(Property::class)[0] ?? null;
            if ($attribute !== null && $property->class === $class->name) {
                $names[$property->name] = '`' . $property->name . '` ' . $attribute->newInstance()->name;
            }
        }

        ksort($names, SORT_FLAG_CASE | SORT_STRING);
        $type = $class->getAttributes(Type::class)[0] ?? null;

        return sprintf(
            "| `%s` | %s | %s |\n",
            $class->getShortName(),
            $type === null ? '–' : implode(', ', $type->newInstance()->names),
            $names === [] ? '–' : implode(', ', $names),
        );
    }

    private static function documentation(): string
    {
        $directory = __DIR__ . '/../../';

        return file_get_contents($directory . 'README.md') . file_get_contents($directory . 'docs/katalogizace.md');
    }
}
