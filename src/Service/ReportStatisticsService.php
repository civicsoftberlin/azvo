<?php

namespace App\Service;

use DateTimeImmutable;
use DateTimeInterface;

class ReportStatisticsService
{
    private const array ABSENCE_KEYS = ['ILL', 'CANCELLED', 'EVENT', 'TRAINING'];
    private const array MEASURE_KEYS = ['MERGED', 'SPECIAL', 'ADDITIONAL', 'SUBSTITUTED'];

    /**
     * @return array{
     *     ticks: list<string>,
     *     weekRanges: list<array{start: string, end: string}>,
     *     data: array{absences: array<string, list<int>>, measures: array<string, list<int>>},
     *     percentageData: array{absences: array<string, list<float>>, measures: array<string, list<float>>},
     *     maxValue: int
     * }
     * @throws \DateMalformedStringException
     */
    public function getSchoolYearStatistics(
        array $reports,
        DateTimeImmutable $today = new DateTimeImmutable('today'),
    ): array {
        $ticks = DateTimeService::getSchoolYearWeekTicks($today);
        $schoolYearStart = DateTimeService::getSchoolYearStart($today);
        $schoolYearEnd = $schoolYearStart->modify('+1 year -1 day');
        $weekRanges = [];
        $weekStart = $schoolYearStart->modify('monday this week');
        foreach ($ticks as $_tick) {
            $weekRanges[] = [
                'start' => $weekStart->format('d.m.Y'),
                'end' => $weekStart->modify('+6 days')->format('d.m.Y'),
            ];
            $weekStart = $weekStart->modify('+1 week');
        }

        $weekIndices = array_flip($ticks);
        $data = [
            'absences' => array_fill_keys(self::ABSENCE_KEYS, array_fill(0, count($ticks), 0)),
            'measures' => array_fill_keys(self::MEASURE_KEYS, array_fill(0, count($ticks), 0)),
        ];

        foreach ($reports as $report) {
            $date = $report['DATE'] ?? null;
            if ($date instanceof DateTimeInterface) {
                $date = DateTimeImmutable::createFromInterface($date);
            } elseif (is_string($date) && '' !== $date) {
                $date = new DateTimeImmutable($date);
            } else {
                continue;
            }

            $dateString = $date->format('Y-m-d');
            if ($dateString < $schoolYearStart->format('Y-m-d') || $dateString > $schoolYearEnd->format('Y-m-d')) {
                continue;
            }

            $weekNumber = $date->format('W');
            $weekTick = $weekNumber === '01' ? $date->format('o') : $weekNumber;
            if (!isset($weekIndices[$weekTick])) {
                continue;
            }

            $weekIndex = $weekIndices[$weekTick];
            foreach (self::ABSENCE_KEYS as $key) {
                $data['absences'][$key][$weekIndex] += (int) ($report[$key] ?? 0);
            }
            foreach (self::MEASURE_KEYS as $key) {
                $data['measures'][$key][$weekIndex] += (int) ($report[$key] ?? 0);
            }
        }

        $maxValue = 0;
        $percentageData = [];
        foreach ($data as $groupName => $groupData) {
            $percentageData[$groupName] = array_fill_keys(array_keys($groupData), array_fill(0, count($ticks), 0.0));

            foreach ($ticks as $weekIndex => $_tick) {
                $weeklyTotal = 0;
                foreach ($groupData as $seriesData) {
                    $weeklyTotal += $seriesData[$weekIndex];
                }

                $maxValue = max($maxValue, $weeklyTotal);
                foreach ($groupData as $key => $seriesData) {
                    $percentageData[$groupName][$key][$weekIndex] = $weeklyTotal > 0
                        ? ($seriesData[$weekIndex] / $weeklyTotal) * 100
                        : 0.0;
                }
            }
        }

        return [
            'ticks' => $ticks,
            'weekRanges' => $weekRanges,
            'data' => $data,
            'percentageData' => $percentageData,
            'maxValue' => $maxValue,
        ];
    }
}
