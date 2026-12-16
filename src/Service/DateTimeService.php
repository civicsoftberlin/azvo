<?php

namespace App\Service;

use DateInterval;
use DateMalformedPeriodStringException;
use DateMalformedStringException;
use DatePeriod;
use DateTimeImmutable;

class DateTimeService
{

    /**
     * Lädt Zeiträume (Feiertage oder Schulferien) über die OpenHolidays API mit lokalem Datei-Cache.
     * @throws DateMalformedStringException
     * @throws DateMalformedPeriodStringException
     */
    public static function fetchOpenHolidaysBerlin(string $type, int $year): array
    {
        // $type ist entweder 'PublicHolidays' (Feiertage) oder 'SchoolHolidays' (Schulferien)
        $cacheFile = sys_get_temp_dir() . "/berlin_{$type}_{$year}.json";

        if (file_exists($cacheFile) && (time() - filemtime($cacheFile) < 86400 * 7)) {
            $json = file_get_contents($cacheFile);
        } else {
            $query = http_build_query([
                'countryIsoCode'  => 'DE',
                'subdivisionCode' => 'DE-BE',
                'validFrom'       => sprintf('%04d-01-01', $year),
                'validTo'         => sprintf('%04d-12-31', $year),
            ]);

            $url = 'https://openholidaysapi.org' . '/' . $type . '?' . $query;

            $context = stream_context_create(['http' => ['header' => "Accept: application/json\r\n"]]);
            $json = @file_get_contents($url, false, $context);

            if ($json === false) {
                return []; // Fallback bei Netzwerkfehler
            }
            file_put_contents($cacheFile, $json);
        }

        $data = json_decode($json, true) ?? [];
        $blockedDates = [];

        // Alle Tage zwischen startDate und endDate als 'Y-m-d' sammeln
        foreach ($data as $entry) {
            $start = new DateTimeImmutable($entry['startDate']);
            $end = new DateTimeImmutable($entry['endDate'])->modify('+1 day'); // inkl. Enddatum

            foreach (new DatePeriod($start, new DateInterval('P1D'), $end) as $day) {
                $blockedDates[] = $day->format('Y-m-d');
            }
        }

        return array_unique($blockedDates);
    }

    /**
     * @throws DateMalformedStringException
     * @throws DateMalformedPeriodStringException
     */
    public static function isSchoolday(DateTimeImmutable $date = new DateTimeImmutable("now")): bool
    {
        $weekday = (int) $date->format('N');

        // Nur am Montag weitermachen
        if ($weekday !== 1) {
            return false;
        }

        $year = $date->format('Y');
        $publicHolidays = self::fetchOpenHolidaysBerlin('PublicHolidays', $year);
        $schoolHolidays = self::fetchOpenHolidaysBerlin('SchoolHolidays', $year);
        $excludedDates = array_merge($publicHolidays, $schoolHolidays);

        $count = 0;
        for($i = 0; $i < 5; $i++) {
            $dateString = $date->modify(sprintf("+ %d days", $i))->format('Y-m-d');

            if (!in_array($dateString, $excludedDates, true)) {
                $count++;
            }
        }
        if ($count > 0) {
            return true;
        }
        return false;
    }

    /**
     * @throws DateMalformedStringException
     * @throws DateMalformedPeriodStringException
     */
    public static function isSchooldayDate(DateTimeImmutable $date): bool
    {
        $weekday = (int) $date->format('N');
        if ($weekday > 5) {
            return false;
        }

        $year = (int) $date->format('Y');
        $excludedDates = array_merge(
            self::fetchOpenHolidaysBerlin('PublicHolidays', $year),
            self::fetchOpenHolidaysBerlin('SchoolHolidays', $year),
        );

        return !in_array($date->format('Y-m-d'), $excludedDates, true);
    }

    /**
     * Zählt Wochentage in Monat $month abzüglich Berliner Feiertagen UND Schulferien.
     * @throws DateMalformedPeriodStringException
     * @throws DateMalformedStringException
     */
    public static function countDaysWithoutHolidaysAndVacations(int $year, int $month, array $targetDays = [1, 2, 3, 4, 5]): int
    {
        $start = new DateTimeImmutable(sprintf('%04d-%02d-01', $year, $month));
        $end = $start->modify('first day of next month');

        $publicHolidays = self::fetchOpenHolidaysBerlin('PublicHolidays', $year);
        $schoolHolidays = self::fetchOpenHolidaysBerlin('SchoolHolidays', $year);
        $excludedDates = array_merge($publicHolidays, $schoolHolidays);

        $count = 0;
        foreach (new DatePeriod($start, new DateInterval('P1D'), $end) as $day) {
            $weekday = (int) $day->format('N');
            $dateString = $day->format('Y-m-d');

            if (in_array($weekday, $targetDays, true) && !in_array($dateString, $excludedDates, true)) {
                $count++;
            }
        }

        return $count;
    }

    public static function getSchoolYearWeekTicks(DateTimeImmutable $today = new DateTimeImmutable('today')): array
    {
        $schoolYearStart = self::getSchoolYearStart($today);
        $schoolYearEnd = $schoolYearStart->modify('+1 year -1 day');
        $weekStart = $schoolYearStart->modify('monday this week');
        $weeks = [];

        while ($weekStart <= $schoolYearEnd) {
            $weekNumber = $weekStart->format('W');
            $weeks[] = $weekNumber === '01' ? $weekStart->format('o') : $weekNumber;
            $weekStart = $weekStart->modify('+1 week');
        }

        return $weeks;
    }

    public static function getSchoolYearStart(DateTimeImmutable $today = new DateTimeImmutable('today')): DateTimeImmutable
    {
        $schoolYearStart = new DateTimeImmutable(sprintf('%04d-08-01', $today->format('Y')));
        if ($today < $schoolYearStart) {
            $schoolYearStart = $schoolYearStart->modify('-1 year');
        }

        return $schoolYearStart;
    }

}
