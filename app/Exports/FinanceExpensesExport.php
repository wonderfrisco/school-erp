<?php

namespace App\Exports;

use App\Models\FinanceExpense;
use App\Models\FinancePayment;
use App\Models\Term;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\Legend;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class FinanceExpensesExport
{
    private const DATA_START = 5;
    private const COLS       = ['A','B','C','D','E','F','G'];
    private const LAST_COL   = 'G';

    private const COLOR_BANNER_BG  = 'DC2626'; // red-600
    private const COLOR_STRIP_BG   = 'FEE2E2'; // red-100
    private const COLOR_STRIP_TEXT = '7F1D1D'; // red-900
    private const COLOR_HEADER_BG  = '1F2937'; // gray-900
    private const COLOR_BORDER     = 'DC2626';
    private const COLOR_ROW_ALT    = 'FFF1F2'; // rose-50
    private const COLOR_MUTED      = '9CA3AF';
    private const COLOR_AMOUNT     = 'DC2626';
    private const COLOR_TOTAL_BG   = 'FEE2E2';

    private Collection $expenses;
    private string $currency;
    private string $termLabel;
    private string $filterLabel;

    public function __construct(private readonly ?Term $term, private readonly array $filters = [])
    {
        $search     = $filters['exp_search'] ?? null;
        $categoryId = $filters['exp_cat']    ?? null;
        $method     = $filters['exp_method'] ?? null;

        $this->expenses = FinanceExpense::with(['category', 'recordedBy'])
            ->when($term,       fn($q) => $q->where('term_id', $term->id))
            ->when($search,     fn($q) => $q->where('description', 'like', "%{$search}%"))
            ->when($categoryId, fn($q) => $q->where('finance_category_id', $categoryId))
            ->when($method,     fn($q) => $q->where('payment_method', $method))
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get();

        $this->currency    = school_currency();
        $this->termLabel   = $term?->name ?? 'All Terms';
        $this->filterLabel = $this->buildFilterLabel();
    }

    private function buildFilterLabel(): string
    {
        $parts = [];
        if (!empty($this->filters['exp_search'])) $parts[] = 'Search: "' . $this->filters['exp_search'] . '"';
        if (!empty($this->filters['exp_cat']))    $parts[] = 'Category filtered';
        if (!empty($this->filters['exp_method'])) $parts[] = 'Method: ' . $this->filters['exp_method'];
        return $parts ? '  ·  ' . implode('  ·  ', $parts) : '';
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();

        $expSheet = $spreadsheet->getActiveSheet();
        $expSheet->setTitle('Expenses');
        $expSheet->setShowGridlines(false);
        $this->buildExpensesSheet($expSheet);

        $sumSheet = $spreadsheet->createSheet();
        $sumSheet->setTitle('Summary');
        $sumSheet->setShowGridlines(false);
        $this->buildSummarySheet($sumSheet);

        $spreadsheet->setActiveSheetIndex(0);
        return $spreadsheet;
    }

    private function buildExpensesSheet(Worksheet $sheet): void
    {
        $cols    = $this->columnDefs();
        $lastCol = self::LAST_COL;

        // Row 1 — banner
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper(current_school()->name));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_BANNER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical'   => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        // Row 2 — subtitle strip
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2',
            'Finance Expenses Register     |     ' . $this->termLabel .
            $this->filterLabel .
            '     |     Generated: ' . now()->format('d M Y'));
        $sheet->getStyle('A2')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => self::COLOR_STRIP_TEXT]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_STRIP_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical'   => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // Row 3 — spacer
        $sheet->getRowDimension(3)->setRowHeight(8);

        // Row 4 — column headers
        foreach ($cols as $i => $col) {
            $sheet->setCellValue(self::COLS[$i] . '4', $col['label']);
        }
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_HEADER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical'   => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getStyle('F4')->applyFromArray([
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_BANNER_BG]],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);

        $sheet->freezePane('A' . self::DATA_START);
        foreach ($cols as $i => $col) {
            $sheet->getColumnDimension(self::COLS[$i])->setWidth($col['width']);
        }

        // Data rows
        $count   = $this->expenses->count();
        $lastRow = self::DATA_START + max($count, 1) - 1;

        foreach ($this->expenses as $i => $e) {
            $r = self::DATA_START + $i;
            $sheet->setCellValue("A{$r}", $i + 1);
            $sheet->setCellValue("B{$r}", $e->expense_date?->format('d/m/Y'));
            $sheet->setCellValue("C{$r}", $e->description);
            $sheet->setCellValue("D{$r}", $e->category?->name ?? '');
            $sheet->setCellValue("E{$r}", FinancePayment::PAYMENT_METHODS[$e->payment_method] ?? $e->payment_method);
            $sheet->setCellValue("F{$r}", $e->amount);
            $sheet->setCellValue("G{$r}", $e->recordedBy?->name ?? '');

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_ROW_ALT]],
                ]);
            }
            $sheet->getStyle("A{$r}")->applyFromArray([
                'font'      => ['color' => ['rgb' => self::COLOR_MUTED], 'size' => 9],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->getStyle("B{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$r}")->applyFromArray([
                'font'         => ['bold' => true, 'color' => ['rgb' => self::COLOR_AMOUNT]],
                'alignment'    => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
                'numberFormat' => ['formatCode' => '#,##0.00'],
            ]);
            $sheet->getRowDimension($r)->setRowHeight(18);
        }

        $sheet->getStyle("A4:{$lastCol}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']],
                'outline'    => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_BORDER]],
            ],
        ]);

        // Total row
        $totalRow = self::DATA_START + max($count, 1) + 1;
        $sheet->mergeCells("A{$totalRow}:E{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", 'TOTAL — ' . $count . ' ' . ($count === 1 ? 'expense' : 'expenses'));
        $sheet->setCellValue("F{$totalRow}", $this->expenses->sum('amount'));
        $sheet->getStyle("A{$totalRow}:{$lastCol}{$totalRow}")->applyFromArray([
            'font'    => ['bold' => true, 'size' => 10, 'color' => ['rgb' => self::COLOR_STRIP_TEXT]],
            'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_TOTAL_BG]],
            'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_BORDER]]],
        ]);
        $sheet->getStyle("A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("F{$totalRow}")->applyFromArray([
            'alignment'    => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
            'numberFormat' => ['formatCode' => '#,##0.00'],
        ]);
        $sheet->getRowDimension($totalRow)->setRowHeight(22);
    }

    private function buildSummarySheet(Worksheet $sheet): void
    {
        $byCategory = $this->expenses->groupBy(fn($e) => $e->category?->name ?? 'Uncategorised');
        $byMethod   = $this->expenses->groupBy(fn($e) => FinancePayment::PAYMENT_METHODS[$e->payment_method] ?? $e->payment_method);

        $sheet->mergeCells('A1:F1');
        $sheet->setCellValue('A1', strtoupper(current_school()->name) . '  —  ' . $this->termLabel . ' · Expenses Summary');
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 12, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_BANNER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical'   => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(28);

        $row = 3;
        [$catStart, $catEnd] = $this->writeSummarySection($sheet, $row, 'By Category', $byCategory);
        $row = $catEnd + 3;
        [$methodStart, $methodEnd] = $this->writeSummarySection($sheet, $row, 'By Payment Method', $byMethod);

        if ($catStart <= $catEnd) {
            $this->addDonutChart($sheet, 'chart_cat', 'Expenses by Category', 'Summary', $catStart, $catEnd, 'E2', 'N18');
        }
        if ($methodStart <= $methodEnd) {
            $this->addColumnChart($sheet, 'chart_method', 'Expenses by Method', 'Summary', $methodStart, $methodEnd, 'E20', 'N36');
        }

        $sheet->getColumnDimension('A')->setWidth(28);
        $sheet->getColumnDimension('B')->setWidth(10);
        $sheet->getColumnDimension('C')->setWidth(16);
        $sheet->getColumnDimension('D')->setWidth(3);
        foreach (['E','F','G','H','I','J','K','L','M','N'] as $c) {
            $sheet->getColumnDimension($c)->setWidth(10);
        }
    }

    private function writeSummarySection(Worksheet $sheet, int &$row, string $title, Collection $grouped): array
    {
        $sheet->mergeCells("A{$row}:C{$row}");
        $sheet->setCellValue("A{$row}", $title);
        $sheet->getStyle("A{$row}")->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => self::COLOR_STRIP_TEXT]],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_STRIP_BG]],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(20);
        $row++;

        $sheet->setCellValue("A{$row}", 'Name');
        $sheet->setCellValue("B{$row}", 'Count');
        $sheet->setCellValue("C{$row}", 'Amount (' . $this->currency . ')');
        $sheet->getStyle("A{$row}:C{$row}")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_HEADER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(18);
        $row++;

        $dataStartRow = $row;
        $i = 0;

        foreach ($grouped as $name => $items) {
            $sheet->setCellValue("A{$row}", $name);
            $sheet->setCellValue("B{$row}", $items->count());
            $sheet->setCellValue("C{$row}", $items->sum('amount'));

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$row}:C{$row}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_ROW_ALT]],
                ]);
            }
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$row}")->applyFromArray([
                'font'         => ['bold' => true, 'color' => ['rgb' => self::COLOR_AMOUNT]],
                'alignment'    => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
                'numberFormat' => ['formatCode' => '#,##0.00'],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(17);
            $row++;
            $i++;
        }

        $dataEndRow = $row - 1;

        $sheet->setCellValue("A{$row}", 'TOTAL');
        $sheet->setCellValue("B{$row}", $grouped->sum(fn($g) => $g->count()));
        $sheet->setCellValue("C{$row}", $grouped->sum(fn($g) => $g->sum('amount')));
        $sheet->getStyle("A{$row}:C{$row}")->applyFromArray([
            'font'    => ['bold' => true, 'color' => ['rgb' => self::COLOR_STRIP_TEXT]],
            'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_TOTAL_BG]],
            'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_BORDER]]],
        ]);
        $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("C{$row}")->applyFromArray([
            'alignment'    => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
            'numberFormat' => ['formatCode' => '#,##0.00'],
        ]);
        $sheet->getRowDimension($row)->setRowHeight(20);
        $row++;

        return [$dataStartRow, $dataEndRow];
    }

    private function addDonutChart(Worksheet $sheet, string $chartId, string $title, string $sheetName, int $dataStartRow, int $dataEndRow, string $topLeft, string $bottomRight): void
    {
        $count = $dataEndRow - $dataStartRow + 1;
        $labels = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "'{$sheetName}'!\$A\${$dataStartRow}:\$A\${$dataEndRow}", null, $count);
        $values = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, "'{$sheetName}'!\$C\${$dataStartRow}:\$C\${$dataEndRow}", null, $count);
        $seriesLabel = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, null, null, 1, [$title]);
        $series = new DataSeries(DataSeries::TYPE_DONUTCHART, null, range(0, $count - 1), [$seriesLabel], [$labels], [$values]);
        $chart = new Chart($chartId, new Title($title), new Legend(Legend::POSITION_RIGHT, null, false), new PlotArea(null, [$series]), true, 'gap');
        $chart->setTopLeftPosition($topLeft);
        $chart->setBottomRightPosition($bottomRight);
        $sheet->addChart($chart);
    }

    private function addColumnChart(Worksheet $sheet, string $chartId, string $title, string $sheetName, int $dataStartRow, int $dataEndRow, string $topLeft, string $bottomRight): void
    {
        $count = $dataEndRow - $dataStartRow + 1;
        $categories = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "'{$sheetName}'!\$A\${$dataStartRow}:\$A\${$dataEndRow}", null, $count);
        $values = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, "'{$sheetName}'!\$C\${$dataStartRow}:\$C\${$dataEndRow}", null, $count);
        $seriesLabel = new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, null, null, 1, [$title]);
        $series = new DataSeries(DataSeries::TYPE_BARCHART, DataSeries::GROUPING_CLUSTERED, range(0, 0), [$seriesLabel], [$categories], [$values]);
        $series->setPlotDirection(DataSeries::DIRECTION_COL);
        $chart = new Chart($chartId, new Title($title), new Legend(Legend::POSITION_BOTTOM, null, false), new PlotArea(null, [$series]), true, 'gap');
        $chart->setTopLeftPosition($topLeft);
        $chart->setBottomRightPosition($bottomRight);
        $sheet->addChart($chart);
    }

    private function columnDefs(): array
    {
        return [
            ['label' => '#',                                'width' => 6],
            ['label' => 'Date',                             'width' => 14],
            ['label' => 'Description',                      'width' => 40],
            ['label' => 'Category',                         'width' => 22],
            ['label' => 'Method',                           'width' => 14],
            ['label' => 'Amount (' . $this->currency . ')', 'width' => 16],
            ['label' => 'Recorded By',                      'width' => 22],
        ];
    }
}
