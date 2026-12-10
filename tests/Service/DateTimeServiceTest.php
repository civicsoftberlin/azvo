<?php

namespace App\Tests\Service;

use App\Service\DateTimeService;
use DateMalformedPeriodStringException;
use DateMalformedStringException;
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

}
