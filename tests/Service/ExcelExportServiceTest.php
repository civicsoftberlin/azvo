<?php

namespace App\Tests\Service;

use App\Entity\TeacherDebutat;
use App\Service\ExcelExportService;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PHPUnit\Framework\TestCase;

final class ExcelExportServiceTest extends TestCase
{
    private ExcelExportService $service;

    protected function setUp(): void
    {
        $this->service = new ExcelExportService();
    }

    public function testSummaryRowsMergeLabelsAndPutValuesIntoResultColumn(): void
    {
        $sheet = $this->createSheet();

        $hasOvertime = $this->service->createSheetContent(
            $sheet,
            $this->columns(),
            [
                ['MUE', '01.09.2026', '1a', 2, 'Vertretung', '', 3.5, '', 1, '', '', ''],
                ['MUE', '02.09.2026', '1a', 2, 'Vertretung', '', 1.5, '', 2, '', '', ''],
            ],
            (new TeacherDebutat())->setThreshold(4),
            5,
        );

        self::assertTrue($hasOvertime);

        // Leerzeile zwischen Daten und Auswertung, damit LibreOffice die
        // Auswertungszeilen nicht in den Autofilter hineinzieht.
        self::assertSame('A1:L3', $sheet->getAutoFilter()->getRange());
        self::assertNull($sheet->getCell('A4')->getValue());

        self::assertSame('Zwischensumme:', $sheet->getCell('A5')->getValue());
        self::assertArrayHasKey('A5:F5', $sheet->getMergeCells());
        self::assertSame('=SUM(G2:G3)', $sheet->getCell('G5')->getValue());

        self::assertSame('Pflichtstunden:', $sheet->getCell('A6')->getValue());
        self::assertArrayHasKey('A6:F6', $sheet->getMergeCells());
        self::assertSame(4, $sheet->getCell('G6')->getValue());

        self::assertSame('Summe:', $sheet->getCell('A7')->getValue());
        self::assertArrayHasKey('A7:F7', $sheet->getMergeCells());
        self::assertSame('=IF(G5>=G6, G5-G6, 0)', $sheet->getCell('G7')->getValue());
    }

    public function testResultColumnFollowsTheColumnConfiguration(): void
    {
        $columns = [
            ['header' => 'Lehrkraft', 'align' => 'left'],
            ['header' => 'Datum', 'align' => 'left'],
            ['header' => 'Differenz', 'align' => 'right', 'sum' => true, 'role' => 'result'],
        ];

        $sheet = $this->createSheet();
        $this->service->createSheetContent(
            $sheet,
            $columns,
            [['MUE', '01.09.2026', 2]],
            (new TeacherDebutat())->setThreshold(1),
            2,
        );

        self::assertArrayHasKey('A4:B4', $sheet->getMergeCells());
        self::assertSame('=SUM(C2:C2)', $sheet->getCell('C4')->getValue());
        self::assertSame(1, $sheet->getCell('C5')->getValue());
    }

    public function testTextColumnsKeepNumericLookingValuesAsStrings(): void
    {
        $columns = [
            ['header' => 'Lehrkraft', 'align' => 'left'],
            ['header' => 'Klasse', 'align' => 'left', 'type' => 'text'],
            ['header' => 'Differenz', 'align' => 'right', 'sum' => true, 'role' => 'result'],
        ];

        $sheet = $this->createSheet();
        $this->service->createSheetContent(
            $sheet,
            $columns,
            [['MUE', '7.1', 2]],
            (new TeacherDebutat())->setThreshold(1),
            2,
        );

        self::assertSame(DataType::TYPE_STRING, $sheet->getCell('B2')->getDataType());
        self::assertSame('7.1', $sheet->getCell('B2')->getValue());
        self::assertSame(NumberFormat::FORMAT_TEXT, $sheet->getStyle('B2')->getNumberFormat()->getFormatCode());
        self::assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('C2')->getDataType());
    }

    public function testRowsAreSortedByConfiguredColumns(): void
    {
        $columns = [
            ['header' => 'Datum', 'align' => 'left', 'sortOrder' => '1', 'sortDirection' => 'ASC'],
            ['header' => 'Schulstunde', 'align' => 'right', 'sortOrder' => '2', 'sortDirection' => 'ASC'],
            ['header' => 'Differenz', 'align' => 'right', 'sum' => true, 'role' => 'result'],
        ];

        $sheet = $this->createSheet();
        $this->service->createSheetContent(
            $sheet,
            $columns,
            [
                ['30.09.2026', 5, 1],
                ['01.10.2026', 2, 2],
                ['30.09.2026', 1, 3],
                ['01.10.2026', 1, 4],
            ],
            new TeacherDebutat(),
            10,
        );

        self::assertSame('30.09.2026', $sheet->getCell('A2')->getValue());
        self::assertSame(1, $sheet->getCell('B2')->getValue());
        self::assertSame('30.09.2026', $sheet->getCell('A3')->getValue());
        self::assertSame(5, $sheet->getCell('B3')->getValue());
        self::assertSame('01.10.2026', $sheet->getCell('A4')->getValue());
        self::assertSame(1, $sheet->getCell('B4')->getValue());
        self::assertSame('01.10.2026', $sheet->getCell('A5')->getValue());
        self::assertSame(2, $sheet->getCell('B5')->getValue());
    }

    public function testRowsRespectDescendingSortDirection(): void
    {
        $columns = [
            ['header' => 'Datum', 'align' => 'left', 'sortOrder' => '1', 'sortDirection' => 'ASC'],
            ['header' => 'Schulstunde', 'align' => 'right', 'sortOrder' => '2', 'sortDirection' => 'DESC'],
            ['header' => 'Differenz', 'align' => 'right', 'sum' => true, 'role' => 'result'],
        ];

        $sheet = $this->createSheet();
        $this->service->createSheetContent(
            $sheet,
            $columns,
            [
                ['30.09.2026', 1, 1],
                ['01.10.2026', 1, 2],
                ['30.09.2026', 5, 3],
                ['01.10.2026', 2, 4],
            ],
            new TeacherDebutat(),
            10,
        );

        self::assertSame(5, $sheet->getCell('B2')->getValue());
        self::assertSame(1, $sheet->getCell('B3')->getValue());
        self::assertSame(2, $sheet->getCell('B4')->getValue());
        self::assertSame(1, $sheet->getCell('B5')->getValue());
    }

    public function testClassColumnIsForcedToTextEvenWithoutTypeConfiguration(): void
    {
        $columns = [
            ['header' => 'Lehrkraft', 'align' => 'left'],
            ['header' => 'Klasse', 'align' => 'left'],
            ['header' => 'Differenz', 'align' => 'right', 'sum' => true, 'role' => 'result'],
        ];

        $sheet = $this->createSheet();
        $this->service->createSheetContent(
            $sheet,
            $columns,
            [['MUE', '7.1', 2]],
            (new TeacherDebutat())->setThreshold(1),
            2,
        );

        self::assertSame(DataType::TYPE_STRING, $sheet->getCell('B2')->getDataType());
        self::assertSame('7.1', $sheet->getCell('B2')->getValue());
        self::assertSame(NumberFormat::FORMAT_TEXT, $sheet->getStyle('B2')->getNumberFormat()->getFormatCode());
    }

    public function testFallsBackToSumColumnWhenRoleIsMissing(): void
    {
        $columns = [
            ['header' => 'Lehrkraft', 'align' => 'left'],
            ['header' => 'Differenz', 'align' => 'right', 'sum' => true],
        ];

        $sheet = $this->createSheet();
        $this->service->createSheetContent(
            $sheet,
            $columns,
            [['MUE', 2]],
            (new TeacherDebutat())->setThreshold(1),
            2,
        );

        self::assertSame('Zwischensumme:', $sheet->getCell('A4')->getValue());
        self::assertSame('=SUM(B2:B2)', $sheet->getCell('B4')->getValue());
        self::assertSame([], $sheet->getMergeCells());
    }

    public function testMissingThresholdSkipsSummaryRows(): void
    {
        $sheet = $this->createSheet();

        $hasOvertime = $this->service->createSheetContent(
            $sheet,
            $this->columns(),
            [['MUE', '01.09.2026', '1a', 2, 'Vertretung', '', 2, '', 1, '', '', '']],
            new TeacherDebutat(),
            2,
        );

        self::assertFalse($hasOvertime);
        self::assertArrayHasKey('A4:F4', $sheet->getMergeCells());
        self::assertArrayNotHasKey('A5:F5', $sheet->getMergeCells());
    }

    public function testEmptyRowsOnlyWriteTheHeader(): void
    {
        $sheet = $this->createSheet();

        $hasOvertime = $this->service->createSheetContent(
            $sheet,
            $this->columns(),
            [],
            (new TeacherDebutat())->setThreshold(10),
            0,
        );

        self::assertFalse($hasOvertime);
        self::assertSame('Lehrkraft', $sheet->getCell('A1')->getValue());
        self::assertSame([], $sheet->getMergeCells());
    }

    public function testThrowsWhenResultColumnIsMissing(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->createSheetContent(
            $this->createSheet(),
            [['header' => 'Lehrkraft', 'align' => 'left']],
            [['MUE']],
            new TeacherDebutat(),
            1,
        );
    }

    private function createSheet(): Worksheet
    {
        return (new Spreadsheet())->getActiveSheet();
    }

    /**
     * @return array<int, array{header: string, align: string, sum?: bool, role?: string}>
     */
    private function columns(): array
    {
        return [
            ['header' => 'Lehrkraft', 'align' => 'left'],
            ['header' => 'Datum', 'align' => 'left'],
            ['header' => 'Klasse', 'align' => 'left'],
            ['header' => 'Schulstunde', 'align' => 'right'],
            ['header' => 'Grund', 'align' => 'left'],
            ['header' => 'Untis-Kommentar', 'align' => 'left'],
            ['header' => 'Differenz', 'align' => 'right', 'sum' => true, 'role' => 'result'],
            ['header' => 'Systemkommentar', 'align' => 'left'],
            ['header' => 'ID', 'align' => 'right'],
            ['header' => 'ausgeglichen durch ID', 'align' => 'right'],
            ['header' => 'auszugleichen bis', 'align' => 'right'],
            ['header' => 'ausgeglichen am', 'align' => 'right'],
        ];
    }
}
