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

class OverdueBooksExport
{
    use UsesThemeColors;

    // Sheet layout (mirrors BookImportTemplate / ReturnsLogExport's branded style):
    //   Row 1  — School name banner (school theme colour)
    //   Row 2  — Generated-at strip
    //   Row 3  — Spacer
    //   Row 4  — Column headers (dark row)
    //   Row 5+ — Overdue data rows with alternating tints
    //   Last+2 — TOTAL row (count + projected fines)

    private const DATA_START = 5;
    private const COLS       = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'];
    private const LAST_COL   = 'I';

    private const COLOR_HEADER_BG  = '1F2937'; // gray-900
    private const COLOR_MUTED      = '9CA3AF'; // gray-400
    private const COLOR_DANGER     = 'DC2626'; // red-600

    private string $colorBanner;
    private string $colorStrip;
    private string $colorStripText;
    private string $colorBorder;
    private string $colorRowAlt;
    private string $colorTotalBg;

    private Collection $overdue;
    private string $currency;

    public function __construct(private readonly float $fineRate)
    {
        $this->overdue = BookBorrowing::with(['book', 'student', 'staff'])
            ->whereNull('returned_date')
            ->where('due_date', '<', today())
            ->orderBy('due_date')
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
        $sheet->setTitle('Overdue');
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

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'Overdue Books     |     Generated: ' . now()->format('d M Y'));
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

        $count = $this->overdue->count();
        $lastRow = self::DATA_START + max($count, 1) - 1;
        $totalFine = 0;

        foreach ($this->overdue as $i => $b) {
            $row = self::DATA_START + $i;
            $daysOverdue = (int) $b->due_date->diffInDays(today(), true);
            $fine = $daysOverdue * $this->fineRate;
            $totalFine += $fine;

            $sheet->setCellValue("A{$row}", $i + 1);
            $sheet->setCellValue("B{$row}", $b->book?->title);
            $sheet->setCellValue("C{$row}", $b->book?->barcode);
            $sheet->setCellValue("D{$row}", $b->student?->full_name ?? $b->staff?->full_name);
            $sheet->setCellValue("E{$row}", ucfirst($b->borrower_type));
            $sheet->setCellValue("F{$row}", $b->due_date?->format('d/m/Y'));
            $sheet->setCellValue("G{$row}", $daysOverdue);
            $sheet->setCellValue("H{$row}", $fine);
            $sheet->setCellValue("I{$row}", $b->overdue_sms_sent_at ? 'Yes' : 'No');

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $this->colorRowAlt]],
                ]);
            }
            $sheet->getStyle("A{$row}")->applyFromArray([
                'font'      => ['color' => ['rgb' => self::COLOR_MUTED], 'size' => 9],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("G{$row}")->applyFromArray([
                'font'      => ['bold' => true, 'color' => ['rgb' => self::COLOR_DANGER]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->getStyle("H{$row}")->applyFromArray([
                'font'         => ['bold' => true, 'color' => ['rgb' => self::COLOR_DANGER]],
                'alignment'    => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
                'numberFormat' => ['formatCode' => '#,##0.00'],
            ]);
            $sheet->getStyle("I{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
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
        $sheet->setCellValue("A{$totalRow}", 'TOTAL — ' . $count . ' ' . ($count === 1 ? 'book' : 'books') . ' overdue');
        $sheet->setCellValue("H{$totalRow}", $totalFine);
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
            ['label' => '#',                                       'width' => 6],
            ['label' => 'Book',                                    'width' => 32],
            ['label' => 'Barcode',                                 'width' => 16],
            ['label' => 'Borrower',                                'width' => 26],
            ['label' => 'Type',                                    'width' => 12],
            ['label' => 'Due Date',                                'width' => 14],
            ['label' => 'Days Overdue',                            'width' => 14],
            ['label' => 'Fine (' . $this->currency . ')',          'width' => 16],
            ['label' => 'Notified',                                'width' => 12],
        ];
    }
}
