<?php

namespace App\Tests\Service;

use App\Service\ReportStatisticsService;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class ReportStatisticsServiceTest extends TestCase
{
    #[Test]
    public function aggregatesEachReportTypeBySchoolYearWeek(): void
    {
        $statistics = (new ReportStatisticsService())->getSchoolYearStatistics([
            [
                'DATE' => '2026-08-03T00:00:00+00:00',
                'ILL' => 2,
                'CANCELLED' => 1,
                'EVENT' => 3,
                'TRAINING' => 4,
                'MERGED' => 5,
                'SPECIAL' => 6,
                'ADDITIONAL' => 7,
                'SUBSTITUTED' => 8,
            ],
            [
                'DATE' => new DateTimeImmutable('2026-08-04'),
                'ILL' => 1,
                'CANCELLED' => 2,
                'EVENT' => 0,
                'TRAINING' => 1,
                'MERGED' => 1,
                'SPECIAL' => 1,
                'ADDITIONAL' => 1,
                'SUBSTITUTED' => 1,
            ],
            [
                'DATE' => new DateTimeImmutable('2027-01-04'),
                'ILL' => 2,
                'CANCELLED' => 0,
                'EVENT' => 1,
                'TRAINING' => 0,
                'MERGED' => 3,
                'SPECIAL' => 0,
                'ADDITIONAL' => 2,
                'SUBSTITUTED' => 1,
            ],
            [
                'DATE' => new DateTimeImmutable('2026-07-31'),
                'ILL' => 100,
                'MERGED' => 100,
            ],
        ], new DateTimeImmutable('2026-12-13'));

        $week32Index = array_search('32', $statistics['ticks'], true);
        $yearTickIndex = array_search('2027', $statistics['ticks'], true);

        self::assertNotFalse($week32Index);
        self::assertNotFalse($yearTickIndex);
        self::assertSame(['start' => '03.08.2026', 'end' => '09.08.2026'], $statistics['weekRanges'][$week32Index]);
        self::assertSame(['start' => '04.01.2027', 'end' => '10.01.2027'], $statistics['weekRanges'][$yearTickIndex]);
        self::assertSame(3, $statistics['data']['absences']['ILL'][$week32Index]);
        self::assertSame(3, $statistics['data']['absences']['CANCELLED'][$week32Index]);
        self::assertSame(3, $statistics['data']['absences']['EVENT'][$week32Index]);
        self::assertSame(5, $statistics['data']['absences']['TRAINING'][$week32Index]);
        self::assertSame(6, $statistics['data']['measures']['MERGED'][$week32Index]);
        self::assertSame(7, $statistics['data']['measures']['SPECIAL'][$week32Index]);
        self::assertSame(8, $statistics['data']['measures']['ADDITIONAL'][$week32Index]);
        self::assertSame(9, $statistics['data']['measures']['SUBSTITUTED'][$week32Index]);
        self::assertSame(2, $statistics['data']['absences']['ILL'][$yearTickIndex]);
        self::assertSame(3, $statistics['data']['measures']['MERGED'][$yearTickIndex]);
        self::assertSame(0, $statistics['data']['absences']['ILL'][0]);
        self::assertSame(30, $statistics['maxValue']);
        self::assertEqualsWithDelta(3 / 14 * 100, $statistics['percentageData']['absences']['ILL'][$week32Index], 0.0001);
        self::assertEqualsWithDelta(9 / 30 * 100, $statistics['percentageData']['measures']['SUBSTITUTED'][$week32Index], 0.0001);
        self::assertSame(0.0, $statistics['percentageData']['absences']['ILL'][0]);
        self::assertSame(0.0, $statistics['percentageData']['measures']['MERGED'][0]);
    }
}