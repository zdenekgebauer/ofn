<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn;

use Codeception\Test\Unit;
use Tests\Support\UnitTester;

class MomentTest extends Unit
{
    protected UnitTester $tester;

    public function testIsBefore(): void
    {
        $morning = Moment::dateTime(new \DateTimeImmutable('2026-07-20T08:00:00+02:00'));
        $day = Moment::date(new \DateTimeImmutable('2026-07-20'));
        $nextDay = Moment::date(new \DateTimeImmutable('2026-07-21'));

        $this->tester->assertFalse($morning->isBefore($day));
        $this->tester->assertFalse($day->isBefore($morning));
        $this->tester->assertTrue($morning->isBefore($nextDay));
        $this->tester->assertTrue($day->isBefore($nextDay));
        $this->tester->assertFalse($nextDay->isBefore($day));
    }

    public function testIsBeforeComparesTimeZones(): void
    {
        $prague = Moment::dateTime(new \DateTimeImmutable('2026-07-20T08:00:00+02:00'));
        $utc = Moment::dateTime(new \DateTimeImmutable('2026-07-20T07:00:00+00:00'));
        $this->tester->assertTrue($prague->isBefore($utc));
        $this->tester->assertFalse($utc->isBefore($prague));
        $this->tester->assertFalse($utc->isBefore($utc));
    }

    public function testUnspecifiedHasNoTime(): void
    {
        $this->tester->assertFalse(Moment::unspecified()->hasTime);
    }

    public function testUnspecifiedIsNeverBefore(): void
    {
        $day = Moment::date(new \DateTimeImmutable('2026-07-20'));
        $this->tester->assertFalse(Moment::unspecified()->isBefore($day));
        $this->tester->assertFalse($day->isBefore(Moment::unspecified()));
    }

    public function testValueIsIndependentOfMutableSource(): void
    {
        $source = new \DateTime('2026-07-20');
        $moment = Moment::date($source);
        $source->modify('+1 year');
        $this->tester->assertSame('2026', $moment->value?->format('Y'));
    }
}
