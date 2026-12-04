<?php

namespace App\Service;

use App\Entity\TeacherDebutat;
use DateTimeImmutable;
use DateTimeInterface;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExcelExportService
{
    private const ALIGNMENT_MAP = [
        'left' => Alignment::HORIZONTAL_LEFT,
        'center' => Alignment::HORIZONTAL_CENTER,
        'right' => Alignment::HORIZONTAL_RIGHT,
    ];

    private const SUMMARY_FILL = [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['argb' => 'FFE0E0E0'],
    ];

    private const COLUMN_TYPE_TEXT = 'text';
    private const CLASS_HEADER = 'Klasse';

    /**
     * Befüllt ein vorhandenes Arbeitsblatt mit Kopfzeile, Daten und Auswertungszeilen.
     *
     * Die Ergebnisspalte wird über 'role' => 'result' in der Spaltenkonfiguration
     * bestimmt; fehlt die Markierung, wird die Spalte mit 'sum' => true verwendet.
     * Die Beschriftungen der Auswertungszeilen werden über alle Spalten links davon
     * gemergt, der Wert steht in der Ergebnisspalte. Spalten mit 'sortOrder' und
     * optional 'sortDirection' (ASC/DESC) sortieren die Datenzeilen vor dem Schreiben.
     *
     * @param array<int, array{header: string, align?: string, sum?: bool, role?: string, type?: string, sortOrder?: int|string, sortDirection?: string}> $columns
     * @param array<int, array<int, mixed>>                                                $rows
     *
     * @return bool true, wenn die Summe die Pflichtstunden überschreitet
     */
    public function createSheetContent(Worksheet $sheet, array $columns, array $rows, TeacherDebutat $teacherDebutat, int $sum): bool
    {
        return $this->buildSheet($sheet, $columns, $rows, $teacherDebutat->getThreshold(), $sum);
    }

    /**
     * Erstellt einen XLSX-Download-Stream mit Summenzeile und Formatierung.
     *
     * @param array<int, array{header: string, align?: string, sum?: bool, role?: string, type?: string, sortOrder?: int|string, sortDirection?: string}> $columns
     * @param array<int, array<int, mixed>>                                                $rows
     * @param string                                                                       $filename Dateiname ohne Endung
     * @param int|null                                                                     $threshold Pflichtstunden; ohne Wert entfallen die Auswertungszeilen
     * @param int|null                                                                     $soll     Derzeit unbenutzt (Deputat-Zeile deaktiviert)
     */
    public function createXlsxResponse(array $columns, array $rows, string $filename, int $sum, ?int $threshold = null, ?int $soll = null): StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Export');

        $this->buildSheet($sheet, $columns, $rows, $threshold, $sum);

        $response = new StreamedResponse(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        });

        $response->headers->set('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $response->headers->set('Content-Disposition', 'attachment; filename="' . $filename);
        $response->headers->set('Cache-Control', 'max-age=0');

        return $response;
    }

    /**
     * @param array<int, array{header: string, align?: string, sum?: bool, role?: string, type?: string, sortOrder?: int|string, sortDirection?: string}> $columns
     * @param array<int, array<int, mixed>>                                                $rows
     */
    private function buildSheet(Worksheet $sheet, array $columns, array $rows, ?int $threshold, int $sum): bool
    {
        $this->writeHeader($sheet, $columns);
        $rows = $this->sortRows($rows, $columns);
        $this->writeDataRows($sheet, $columns, $rows);

        $sheet->freezePane('A2');

        if ($rows === []) {
            return false;
        }

        $resultIndex = $this->resolveResultIndex($columns);
        $resultLetter = Coordinate::stringFromColumnIndex($resultIndex + 1);
        $labelEndLetter = Coordinate::stringFromColumnIndex($resultIndex);
        $lastColumnLetter = Coordinate::stringFromColumnIndex(count($columns));
        $firstDataRow = 2;
        $lastDataRow = count($rows) + 1;

        // Eine Leerzeile trennt Daten und Auswertung. LibreOffice erweitert den
        // anonymen Datenbankbereich eines Autofilters beim Öffnen des Filter-
        // Dropdowns sonst um direkt angrenzende, nicht leere Zeilen und würde
        // die Auswertungszeilen mitfiltern.
        $summaryRow = $lastDataRow + 2;

        // Auto-Filter nur über die Datenzeilen, nicht über die Auswertungszeilen
        $sheet->setAutoFilter(sprintf('A1:%s%d', $lastColumnLetter, $lastDataRow));

        // 1. Zwischensumme der Ergebnisspalte
        $this->writeSummaryRow(
            sheet: $sheet,
            row: $summaryRow,
            label: 'Zwischensumme:',
            resultLetter: $resultLetter,
            labelEndLetter: $labelEndLetter,
            lastColumnLetter: $lastColumnLetter,
            value: sprintf('=SUM(%s%d:%s%d)', $resultLetter, $firstDataRow, $resultLetter, $lastDataRow),
            rowStyle: [
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => 'FF000000']],
                ],
            ],
        );

        if ($threshold === null) {
            return false;
        }

        $thresholdRow = $summaryRow + 1;
        $totalRow = $thresholdRow + 1;

        // 2. Pflichtstunden
        $this->writeSummaryRow(
            sheet: $sheet,
            row: $thresholdRow,
            label: 'Pflichtstunden:',
            resultLetter: $resultLetter,
            labelEndLetter: $labelEndLetter,
            lastColumnLetter: $lastColumnLetter,
            value: $threshold,
        );

        $hasOvertime = ($sum - $threshold) > 0;

        // 3. Summe = Überschuss über den Pflichtstunden
        $this->writeSummaryRow(
            sheet: $sheet,
            row: $totalRow,
            label: 'Summe:',
            resultLetter: $resultLetter,
            labelEndLetter: $labelEndLetter,
            lastColumnLetter: $lastColumnLetter,
            value: sprintf(
                '=IF(%s%d>=%s%d, %s%d-%s%d, 0)',
                $resultLetter,
                $summaryRow,
                $resultLetter,
                $thresholdRow,
                $resultLetter,
                $summaryRow,
                $resultLetter,
                $thresholdRow,
            ),
            rowStyle: [
                'font' => ['bold' => true],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF2C3E50']],
                    'bottom' => ['borderStyle' => Border::BORDER_DOUBLE, 'color' => ['argb' => 'FF2C3E50']],
                ],
            ],
            valueStyle: $hasOvertime ? [
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FFCDD2']],
            ] : [],
        );

        return $hasOvertime;
    }

    /**
     * @param array<int, array{header: string, align?: string, type?: string, sortOrder?: int|string, sortDirection?: string}> $columns
     */
    private function writeHeader(Worksheet $sheet, array $columns): void
    {
        foreach ($columns as $index => $column) {
            $letter = Coordinate::stringFromColumnIndex($index + 1);

            $sheet->setCellValue($letter . '1', $column['header']);
            $sheet->getStyle($letter . '1')->applyFromArray([
                'font' => ['bold' => true],
                'alignment' => ['horizontal' => self::ALIGNMENT_MAP[$column['align'] ?? 'left'] ?? Alignment::HORIZONTAL_LEFT],
                'fill' => self::SUMMARY_FILL,
            ]);
            $sheet->getColumnDimension($letter)->setAutoSize(true);
        }
    }

    /**
     * @param array<int, array{header: string, align?: string, type?: string, sortOrder?: int|string, sortDirection?: string}> $columns
     * @param array<int, array<int, mixed>>                                    $rows
     */
    private function writeDataRows(Worksheet $sheet, array $columns, array $rows): void
    {
        foreach ($rows as $offset => $row) {
            $rowNumber = $offset + 2;

            foreach ($columns as $index => $column) {
                $letter = Coordinate::stringFromColumnIndex($index + 1);
                $value = $row[$index] ?? '';

                if ($this->isTextColumn($column)) {
                    // "7.1" muss als Text gespeichert werden, sonst macht Excel bzw.
                    // LibreOffice daraus je nach Ländereinstellung "7,1".
                    $sheet->setCellValueExplicit($letter . $rowNumber, (string) $value, DataType::TYPE_STRING);
                    $sheet->getStyle($letter . $rowNumber)->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
                } else {
                    $sheet->setCellValue($letter . $rowNumber, $value);
                }

                $sheet->getStyle($letter . $rowNumber)->getAlignment()->setHorizontal(
                    self::ALIGNMENT_MAP[$column['align'] ?? 'left'] ?? Alignment::HORIZONTAL_LEFT
                );
            }
        }
    }

    /**
     * Sortiert die Datenzeilen anhand der Spaltenkonfiguration. Spalten mit
     * 'sortOrder' werden in aufsteigender Reihenfolge ihrer Ordnungszahl
     * verglichen, 'sortDirection' bestimmt die Richtung (ASC/DESC).
     *
     * @param array<int, array<int, mixed>> $rows
     * @param array<int, array{header?: string, align?: string, sum?: bool, role?: string, type?: string, sortOrder?: int|string, sortDirection?: string}> $columns
     *
     * @return array<int, array<int, mixed>>
     */
    private function sortRows(array $rows, array $columns): array
    {
        $sortColumns = [];

        foreach ($columns as $index => $column) {
            if (!isset($column['sortOrder'])) {
                continue;
            }

            $sortColumns[] = [
                'index' => $index,
                'order' => (int) $column['sortOrder'],
                'direction' => 'DESC' === strtoupper((string) ($column['sortDirection'] ?? 'ASC')) ? -1 : 1,
            ];
        }

        if ($sortColumns === []) {
            return $rows;
        }

        usort(
            $sortColumns,
            static fn (array $a, array $b): int => $a['order'] <=> $b['order'],
        );

        usort($rows, function (array $a, array $b) use ($sortColumns): int {
            foreach ($sortColumns as $sortColumn) {
                $valueA = $a[$sortColumn['index']] ?? null;
                $valueB = $b[$sortColumn['index']] ?? null;
                $isEmptyA = null === $valueA || '' === $valueA;
                $isEmptyB = null === $valueB || '' === $valueB;

                if ($isEmptyA || $isEmptyB) {
                    if ($isEmptyA && $isEmptyB) {
                        continue;
                    }

                    // Leere Werte stehen unabhängig von der Sortierrichtung am Ende.
                    return $isEmptyA ? 1 : -1;
                }

                $comparison = $this->compareSortValues($valueA, $valueB);
                if (0 !== $comparison) {
                    return $comparison * $sortColumn['direction'];
                }
            }

            return 0;
        });

        return $rows;
    }

    /**
     * Vergleicht zwei Zellwerte für die Sortierung. Datumsangaben werden
     * chronologisch und Zahlen numerisch verglichen, alles andere natürlich
     * als Zeichenkette.
     */
    private function compareSortValues(mixed $valueA, mixed $valueB): int
    {
        if ($valueA instanceof DateTimeInterface && $valueB instanceof DateTimeInterface) {
            return $valueA->getTimestamp() <=> $valueB->getTimestamp();
        }

        $timestampA = $this->parseSortableDate($valueA);
        $timestampB = $this->parseSortableDate($valueB);

        if (null !== $timestampA && null !== $timestampB) {
            return $timestampA <=> $timestampB;
        }

        if (is_numeric($valueA) && is_numeric($valueB)) {
            return (float) $valueA <=> (float) $valueB;
        }

        return strnatcasecmp((string) $valueA, (string) $valueB);
    }

    /**
     * Erkennt die im Export verwendeten Datumsformate und liefert einen
     * vergleichbaren Zeitstempel zurück.
     */
    private function parseSortableDate(mixed $value): ?int
    {
        if ($value instanceof DateTimeInterface) {
            return $value->getTimestamp();
        }

        if (!is_string($value)) {
            return null;
        }

        foreach (['d.m.Y', 'Y-m-d'] as $format) {
            $date = DateTimeImmutable::createFromFormat('!' . $format, $value);

            if ($date instanceof DateTimeImmutable && $date->format($format) === $value) {
                return $date->getTimestamp();
            }
        }

        return null;
    }

    /**
     * Textspalten werden als echte Zeichenketten geschrieben. Neben der expliziten
     * Markierung 'type' => 'text' wird auch die Klasse-Spalte automatisch erkannt,
     * damit "7.1" nicht als Zahl "7,1" angezeigt wird.
     *
     * @param array{header?: string, type?: string} $column
     */
    private function isTextColumn(array $column): bool
    {
        return self::COLUMN_TYPE_TEXT === ($column['type'] ?? null)
            || self::CLASS_HEADER === ($column['header'] ?? null);
    }

    /**
     * Schreibt eine Auswertungszeile: Die Beschriftung wird über alle Spalten links
     * der Ergebnisspalte gemergt, der Wert steht in der Ergebnisspalte.
     *
     * @param array<string, mixed> $rowStyle   Styling für die gesamte Zeile (Rahmen, Füllung, Schrift)
     * @param array<string, mixed> $valueStyle Zusätzliches Styling für die Wert-Zelle
     */
    private function writeSummaryRow(
        Worksheet $sheet,
        int $row,
        string $label,
        string $resultLetter,
        string $labelEndLetter,
        string $lastColumnLetter,
        int|float|string|null $value,
        array $rowStyle = [],
        array $valueStyle = [],
    ): void {
        $sheet->getStyle(sprintf('A%d:%s%d', $row, $lastColumnLetter, $row))->applyFromArray($rowStyle + [
            'fill' => self::SUMMARY_FILL,
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
        ]);

        $sheet->setCellValue('A' . $row, $label);
        if ($labelEndLetter !== 'A') {
            $sheet->mergeCells(sprintf('A%d:%s%d', $row, $labelEndLetter, $row));
        }

        $valueAddress = $resultLetter . $row;
        $sheet->setCellValue($valueAddress, $value);
        $sheet->getStyle($valueAddress)->applyFromArray(array_replace_recursive([
            'fill' => ['fillType' => Fill::FILL_NONE],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
        ], $valueStyle));
    }

    /**
     * Ermittelt die Spalte, in der die Auswertungswerte stehen.
     *
     * @param array<int, array{header?: string, align?: string, sum?: bool, role?: string, type?: string, sortOrder?: int|string, sortDirection?: string}> $columns
     */
    private function resolveResultIndex(array $columns): int
    {
        $resultIndex = null;
        $sumIndex = null;

        foreach ($columns as $index => $column) {
            if (($column['role'] ?? null) === 'result') {
                if ($resultIndex !== null) {
                    throw new InvalidArgumentException('Es darf nur eine Spalte mit \'role\' => \'result\' geben.');
                }
                $resultIndex = $index;
            }

            if (!empty($column['sum'])) {
                if ($sumIndex !== null) {
                    throw new InvalidArgumentException('Es darf nur eine Spalte mit \'sum\' => true geben; sie ist die Ergebnisspalte.');
                }
                $sumIndex = $index;
            }
        }

        $resultIndex ??= $sumIndex;

        if ($resultIndex === null) {
            throw new InvalidArgumentException('Ergebnisspalte fehlt: Bitte eine Spalte mit \'role\' => \'result\' oder \'sum\' => true markieren.');
        }
        if ($resultIndex < 1) {
            throw new InvalidArgumentException('Die Ergebnisspalte darf nicht die erste Spalte sein, da links davon die Beschriftung steht.');
        }
        if ($sumIndex !== null && $sumIndex !== $resultIndex) {
            throw new InvalidArgumentException('Die Spalte mit \'sum\' => true muss die Ergebnisspalte sein.');
        }

        return $resultIndex;
    }
}
