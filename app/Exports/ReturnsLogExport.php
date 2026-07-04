<?php
namespace App\Exports;

use App\Exports\Concerns\UsesThemeColors;
use App\Models\BookBorrowing;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReturnsLogExport
{
    use UsesThemeColors;

    // Sheet layout (mirrors BookImportTemplate's branded style):
    //   Row 1  — School name banner (school theme colour)
    //   Row 2  — Date range / generated-at strip
    //   Row 3  — Spacer
    //   Row 4  — Column headers (dark row)
    //   Row 5+ — Return data rows with alternating tints
    //   Last+2 — TOTAL row (count + fines collected)

    private const DATA_START = 5;
    private const COLS       = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J'];
    private const LAST_COL   = 'J';

    private const COLOR_HEADER_BG  = '1F2937'; // gray-900
    private const COLOR_MUTED      = '9CA3AF'; // gray-400
    private const COLOR_FINE       = 'DC2626'; // red-600

    private string $colorBanner;
    private string $colorStrip;
    private string $colorStripText;
    private string $colorBorder;
    private string $colorRowAlt;
    private string $colorTotalBg;

    private Collection $returns;
    private string $currency;

    public function __construct(private readonly \Carbon\Carbon $from, private readonly \Carbon\Carbon $to)
    {
        $this->returns = BookBorrowing::whereNotNull('returned_date')
            ->whereBetween('returned_date', [$from->toDateString(), $to->toDateString()])
            ->with(['book', 'student', 'staff', 'returnedToUser'])
            ->orderBy('returned_date')
            ->get();

        $this->currency = school_currency();

        $colors = $this->themeColors();
        $this->colorBanner    = $colors['banner'];
        $this->colorStrip     = $colors['light'];
        $this->colorStripText = $colors['dark'];
        $this->colorBorder    = $colors['banner'];
        $this->colorRowAlt    = $colors['light'];
        $this->colorTotalBg   = $colors['light'];
    }

    public function build(): Spreadsheet
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Returns');
        $sheet->setShowGridlines(false);
        $this->buildSheet($sheet);
        return $spreadsheet;
    }

    private function buildSheet(Worksheet $sheet): void
    {
        $cols = $this->columnDefs();
        $lastCol = self::LAST_COL;

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper(current_school()->name));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $this->colorBanner]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        $rangeLabel = $this->from->isSameDay($this->to)
            ? $this->from->format('d M Y')
            : $this->from->format('d M Y') . ' – ' . $this->to->format('d M Y');

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'Returns Log     |     ' . $rangeLabel . '     |     Generated: ' . now()->format('d M Y'));
        $sheet->getStyle('A2')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => $this->colorStripText]],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $this->colorStrip]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        $sheet->getRowDimension(3)->setRowHeight(8);

        foreach ($cols as $i => $col) {
            $sheet->setCellValue(self::COLS[$i] . '4', $col['label']);
        }
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => self::COLOR_HEADER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);

        $sheet->freezePane('A' . self::DATA_START);
        foreach ($cols as $i => $col) {
            $sheet->getColumnDimension(self::COLS[$i])->setWidth($col['width']);
        }

        $count = $this->returns->count();
        $lastRow = self::DATA_START + max($count, 1) - 1;

        foreach ($this->returns as $i => $r) {
            $row = self::DATA_START + $i;
            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->setCellValue("B{$row}", $r->returned_date?->format('d/m/Y'));
            $sheet->setCellValue("C{$row}", $r->book?->title);
            $sheet->setCellValue("D{$row}", $r->book?->barcode);
            $sheet->setCellValue("E{$row}", $r->student?->full_name ?? $r->staff?->full_name);
            $sheet->setCellValue("F{$row}", ucfirst($r->borrower_type));
            $sheet->setCellValue("G{$row}", $r->due_date?->format('d/m/Y'));
            $sheet->setCellValue("H{$row}", (float) $r->fine_amount);
            $sheet->setCellValue("I{$row}", $r->condition_at_return ? ucfirst($r->condition_at_return) : '—');
            $sheet->setCellValue("J{$row}", $r->returnedToUser?->name ?? '—');

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $this->colorRowAlt]],
                ]);
            }
            $sheet->getStyle("A{$row}")->applyFromArray([
                'font'      => ['color' => ['rgb' => self::COLOR_MUTED], 'size' => 9],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("H{$row}")->applyFromArray([
                'font'         => ['bold' => (float) $r->fine_amount > 0, 'color' => ['rgb' => (float) $r->fine_amount > 0 ? self::COLOR_FINE : '111827']],
                'alignment'    => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
                'numberFormat' => ['formatCode' => '#,##0.00'],
            ]);
            $sheet->getRowDimension($row)->setRowHeight(18);
        }

        $sheet->getStyle("A4:{$lastCol}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']],
                'outline'    => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => $this->colorBorder]],
            ],
        ]);

        $totalRow = self::DATA_START + max($count, 1) + 1;
        $sheet->mergeCells("A{$totalRow}:G{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", 'TOTAL — ' . $count . ' ' . ($count === 1 ? 'return' : 'returns'));
        $sheet->setCellValue("H{$totalRow}", $this->returns->sum(fn($r) => (float) $r->fine_amount));
        $sheet->getStyle("A{$totalRow}:{$lastCol}{$totalRow}")->applyFromArray([
            'font'    => ['bold' => true, 'size' => 10, 'color' => ['rgb' => $this->colorStripText]],
            'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $this->colorTotalBg]],
            'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => $this->colorBorder]]],
        ]);
        $sheet->getStyle("A{$totalRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $sheet->getStyle("H{$totalRow}")->applyFromArray([
            'alignment'    => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
            'numberFormat' => ['formatCode' => '#,##0.00'],
        ]);
        $sheet->getRowDimension($totalRow)->setRowHeight(22);
    }

    private function columnDefs(): array
    {
        return [
            ['label' => '#',            'width' => 6],
            ['label' => 'Date Returned', 'width' => 16],
            ['label' => 'Book',          'width' => 32],
            ['label' => 'Barcode',       'width' => 16],
            ['label' => 'Borrower',      'width' => 26],
            ['label' => 'Type',          'width' => 12],
            ['label' => 'Due Date',      'width' => 14],
            ['label' => 'Fine (' . $this->currency . ')', 'width' => 16],
            ['label' => 'Condition',     'width' => 14],
            ['label' => 'Returned By',   'width' => 20],
        ];
    }
}
