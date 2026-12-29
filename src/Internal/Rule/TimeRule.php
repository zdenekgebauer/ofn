<?php

declare(strict_types=1);

namespace ZdenekGebauer\Ofn\Internal\Rule;

use ZdenekGebauer\Ofn\Interval;
use ZdenekGebauer\Ofn\Moment;
use ZdenekGebauer\Ofn\Notice;
use ZdenekGebauer\Ofn\TimeOfDay;
use ZdenekGebauer\Ofn\Violation;
use ZdenekGebauer\Ofn\ViolationCode;

/**
 * @internal
 */
final class TimeRule
{
    /** @return \Generator<int, Violation> */
    public static function checkInterval(Interval $interval, string $path): \Generator
    {
        if ($interval->end->isBefore($interval->start)) {
            yield Violation::error(ViolationCode::INTERVAL_REVERSED, $path, 'Interval ends before it starts');
        }
    }

    /** @return \Generator<int, Violation> */
    public static function checkMoment(Moment $moment, string $path): \Generator
    {
        $year = $moment->value?->format('Y') ?? '0000';
        if (strlen($year) !== 4) {
            yield Violation::error(ViolationCode::INVALID_DATE, $path, 'Year must have four digits');
        }
    }

    /** @return \Generator<int, Violation> */
    public static function checkNotice(Notice $notice, string $path): \Generator
    {
        if ($notice->posted instanceof Moment && $notice->relevantUntil?->isBefore($notice->posted) === true) {
            yield Violation::warning(
                ViolationCode::RELEVANT_UNTIL_BEFORE_POSTED,
                $path . '/relevantní_do',
                'Notice is relevant only until a moment before it was posted',
            );
        }
    }

    /** @return \Generator<int, Violation> */
    public static function checkTimeOfDay(TimeOfDay $timeOfDay, string $path): \Generator
    {
        $start = (string)$timeOfDay->start;
        $end = (string)$timeOfDay->end;
        // times of different length are not comparable as strings, their format is reported separately
        if (strlen($start) === strlen($end) && $end < $start) {
            yield Violation::error(ViolationCode::INTERVAL_REVERSED, $path, 'Time of day ends before it starts');
        }
    }
}
