<?php
namespace App\Exports;

use App\Exports\Concerns\UsesThemeColors;
use App\Models\Book;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AccessionRegisterExport
{
    use UsesThemeColors;

    // Sheet layout (mirrors ReturnsLogExport / OverdueBooksExport's branded style):
    //   Row 1  — School name banner (school theme colour)
    //   Row 2  — Generated-at strip
    //   Row 3  — Spacer
    //   Row 4  — Column headers (dark row)
    //   Row 5+ — Book data rows with alternating tints
    //   Last+2 — TOTAL row (copies + acquisition cost)

    private const DATA_START = 5;
    private const COLS       = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'];
    private const LAST_COL   = 'I';

    private const COLOR_HEADER_BG  = '1F2937'; // gray-900
    private const COLOR_MUTED      = '9CA3AF'; // gray-400
    private const COLOR_COST       = '059669'; // emerald-600

    private string $colorBanner;
    private string $colorStrip;
    private string $colorStripText;
    private string $colorBorder;
    private string $colorRowAlt;
    private string $colorTotalBg;

    private Collection $books;
    private string $currency;

    public function __construct()
    {
        $this->books = Book::orderBy('accession_number')->orderBy('title')->get();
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
        $sheet->setTitle('Accession Register');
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
        $sheet->setCellValue('A2', 'Accession Register     |     Generated: ' . now()->format('d M Y'));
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

        $count = $this->books->count();
        $lastRow = self::DATA_START + max($count, 1) - 1;

        foreach ($this->books as $i => $b) {
            $row = self::DATA_START + $i;
            $sheet->setCellValue("A{$row}", $b->accession_number);
            $sheet->setCellValue("B{$row}", $b->title);
            $sheet->setCellValue("C{$row}", $b->author);
            $sheet->setCellValue("D{$row}", $b->isbn);
            $sheet->setCellValue("E{$row}", $b->category);
            $sheet->setCellValue("F{$row}", $b->quantity);
            $sheet->setCellValue("G{$row}", $b->acquisition_date?->format('d/m/Y'));
            $sheet->setCellValue("H{$row}", $b->acquisition_cost ? (float) $b->acquisition_cost : null);
            $sheet->setCellValue("I{$row}", $b->vendor);

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $this->colorRowAlt]],
                ]);
            }
            $sheet->getStyle("A{$row}")->applyFromArray([
                'font'      => ['color' => ['rgb' => self::COLOR_MUTED], 'size' => 9],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $sheet->getStyle("F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("H{$row}")->applyFromArray([
                'font'         => ['color' => ['rgb' => self::COLOR_COST]],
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
        $sheet->mergeCells("A{$totalRow}:F{$totalRow}");
        $sheet->setCellValue("A{$totalRow}", 'TOTAL — ' . $count . ' ' . ($count === 1 ? 'title' : 'titles') . ', ' . number_format($this->books->sum('quantity')) . ' copies');
        $sheet->setCellValue("H{$totalRow}", (float) $this->books->sum('acquisition_cost'));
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
            ['label' => 'Acc. No.',                       'width' => 12],
            ['label' => 'Title',                          'width' => 32],
            ['label' => 'Author',                         'width' => 24],
            ['label' => 'ISBN',                           'width' => 18],
            ['label' => 'Category',                       'width' => 18],
            ['label' => 'Qty',                             'width' => 8],
            ['label' => 'Acquired',                       'width' => 14],
            ['label' => 'Cost (' . $this->currency . ')', 'width' => 16],
            ['label' => 'Vendor',                         'width' => 22],
        ];
    }
}
