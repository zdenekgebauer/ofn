<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Attribute\DataProvider;
use Codeception\Test\Unit;
use Tests\Support\SchemaReader;
use Tests\Support\UnitTester;

/**
 * Compares enums with official codelists from https://github.com/datagov-cz/ciselniky
 */
class CodelistsTest extends Unit
{
    protected UnitTester $tester;

    /** @return array<string, array{list<\BackedEnum>, string}> */
    public static function provideEnums(): array
    {
        return [
            'accessibility' => [AccessibilityLevel::cases(), 'stupně-přístupnosti'],
            'days' => [DayOfWeek::cases(), 'dny-v-týdnu'],
            'sorted waste' => [SortedWasteType::cases(), 'typy-tříděného-odpadu'],
        ];
    }

    /** @param list<\BackedEnum> $cases */
    #[DataProvider('provideEnums')]
    public function testEnumHasAllItems(array $cases, string $codelist): void
    {
        $file = new \SplFileObject(__DIR__ . '/../Support/Data/codelists/' . $codelist . '.csv');
        $items = [];
        while (!$file->eof()) {
            $items[] = $file->fgetcsv(escape: '')[3] ?? '';
        }

        $items = array_filter($items, static fn(string $item): bool => str_starts_with($item, 'https://'));
        $values = array_map(static fn(\BackedEnum $case): string => (string)$case->value, $cases);
        $this->tester->assertSame(SchemaReader::sorted($items), SchemaReader::sorted($values));
    }
}
