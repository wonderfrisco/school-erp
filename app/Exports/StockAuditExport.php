<?php
namespace App\Exports;

use App\Exports\Concerns\UsesThemeColors;
use App\Models\LibraryStockAudit;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StockAuditExport
{
    use UsesThemeColors;

    // Sheet layout (mirrors AccessionRegisterExport's branded style):
    //   Row 1  — School name banner (school theme colour)
    //   Row 2  — Audit date / conductor strip
    //   Row 3  — Spacer
    //   Row 4  — Column headers (dark row)
    //   Row 5+ — Item rows with alternating tints, condition colour-coded
    //   Last+2 — TOTAL row (expected / found / missing / damaged)

    private const DATA_START = 5;
    private const COLS       = ['A', 'B', 'C', 'D', 'E', 'F'];
    private const LAST_COL   = 'F';

    private const COLOR_HEADER_BG = '1F2937'; // gray-900
    private const COLOR_MUTED     = '9CA3AF'; // gray-400
    private const COLOR_GOOD      = '059669'; // emerald-600
    private const COLOR_DAMAGED   = 'D97706'; // amber-600
    private const COLOR_MISSING   = 'DC2626'; // red-600

    private string $colorBanner;
    private string $colorStrip;
    private string $colorStripText;
    private string $colorBorder;
    private string $colorRowAlt;
    private string $colorTotalBg;

    private LibraryStockAudit $audit;
    private Collection $items;

    public function __construct(LibraryStockAudit $audit)
    {
        $this->audit = $audit;
        $this->items = $audit->items()->with('book')->get()->sortBy(fn($i) => $i->book?->title ?? '')->values();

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
        $sheet->setTitle('Stock Audit');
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

        $scopeLabel = $this->audit->scope_category ? ' (' . $this->audit->scope_category . ')' : ' (Full Catalogue)';
        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'Stock Audit' . $scopeLabel . '     |     ' . $this->audit->audit_date->format('d M Y') . '     |     Conducted by ' . ($this->audit->conductor?->name ?? '—'));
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

        $count = $this->items->count();
        $lastRow = self::DATA_START + max($count, 1) - 1;
        $conditionColor = ['good' => self::COLOR_GOOD, 'damaged' => self::COLOR_DAMAGED, 'missing' => self::COLOR_MISSING];

        foreach ($this->items as $i => $item) {
            $row = self::DATA_START + $i;
            $sheet->setCellValue("A{$row}", $item->book?->title ?? '—');
            $sheet->setCellValue("B{$row}", $item->expected_quantity);
            $sheet->setCellValue("C{$row}", $item->found_quantity);
            $sheet->setCellValue("D{$row}", $item->condition ? ucfirst($item->condition) : '—');
            $sheet->setCellValue("E{$row}", $item->found_quantity !== null ? 'Checked' : 'Not checked');
            $sheet->setCellValue("F{$row}", $item->notes ?? '');

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$row}:{$lastCol}{$row}")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $this->colorRowAlt]],
                ]);
            }
            $sheet->getStyle("B{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("C{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            if ($item->condition) {
                $sheet->getStyle("D{$row}")->applyFromArray([
                    'font'      => ['bold' => true, 'color' => ['rgb' => $conditionColor[$item->condition]]],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
            }
            $sheet->getStyle("E{$row}")->applyFromArray([
                'font'      => ['color' => ['rgb' => self::COLOR_MUTED], 'size' => 9],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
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
        $sheet->setCellValue("A{$totalRow}",
            'TOTAL — ' . $count . ' title(s) · Expected ' . $this->audit->total_expected .
            ' · Found ' . ($this->audit->total_found ?? $this->items->sum('found_quantity')) .
            ' · Missing ' . $this->items->where('condition', 'missing')->count() .
            ' · Damaged ' . $this->items->where('condition', 'damaged')->count()
        );
        $sheet->getStyle("A{$totalRow}:{$lastCol}{$totalRow}")->applyFromArray([
            'font'    => ['bold' => true, 'size' => 10, 'color' => ['rgb' => $this->colorStripText]],
            'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $this->colorTotalBg]],
            'borders' => ['outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => $this->colorBorder]]],
        ]);
        $sheet->getRowDimension($totalRow)->setRowHeight(22);
    }

    private function columnDefs(): array
    {
        return [
            ['label' => 'Book',     'width' => 36],
            ['label' => 'Expected', 'width' => 12],
            ['label' => 'Found',    'width' => 12],
            ['label' => 'Condition', 'width' => 14],
            ['label' => 'Status',   'width' => 14],
            ['label' => 'Notes',    'width' => 30],
        ];
    }
}
