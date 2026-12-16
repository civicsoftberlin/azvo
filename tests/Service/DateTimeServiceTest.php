<?php

namespace App\Tests\Service;

use App\Service\DateTimeService;
use DateMalformedPeriodStringException;
use DateMalformedStringException;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class DateTimeServiceTest extends TestCase
{

    /**
     * @throws DateMalformedStringException
     * @throws DateMalformedPeriodStringException
     */
    #[Test]
    public function countHolidays(): void
    {
        $days = DateTimeService::countDaysWithoutHolidaysAndVacations(2026, 10);
        echo "\n\n";
        $this->assertSame(12, $days);
    }

    #[Test]
    public function weekendDateIsNotASchoolday(): void
    {
        self::assertFalse(DateTimeService::isSchooldayDate(new DateTimeImmutable('2026-10-24')));
    }

    #[Test]
    public function weekdayDuringBerlinAutumnVacationIsNotASchoolday(): void
    {
        self::assertFalse(DateTimeService::isSchooldayDate(new DateTimeImmutable('2026-10-19')));
    }

    #[Test]
    public function schoolYearWeekTicksLabelTheFirstIsoWeekWithItsYear(): void
    {
        $weeks = DateTimeService::getSchoolYearWeekTicks(new DateTimeImmutable('2026-02-01'));

        $yearIndex = array_search('2026', $weeks, true);

        self::assertNotFalse($yearIndex);
        self::assertSame(['52', '2026', '02', '03'], array_slice($weeks, $yearIndex - 1, 4));
    }

    #[Test]
    public function schoolYearWeekTicksStartOnAugustFirst(): void
    {
        $weeks = DateTimeService::getSchoolYearWeekTicks(new DateTimeImmutable('2026-08-01'));

        self::assertSame('31', $weeks[0]);
        self::assertSame(53, count($weeks));
        self::assertContains('2027', $weeks);
    }

}
