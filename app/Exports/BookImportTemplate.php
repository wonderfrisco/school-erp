<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;

class BookImportTemplate implements FromArray, WithEvents
{
    // Sheet layout (mirrors ProtocolImportTemplate):
    //   Row 1  — School name (merged A:I, indigo banner)
    //   Row 2  — Subtitle strip
    //   Row 3  — Spacer
    //   Row 4  — Human-readable column headers (dark row)
    //   Row 5+ — 100 empty data rows for entry

    private const DATA_START = 5;
    private const DATA_ROWS  = 100;
    private const COLS       = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I'];
    private const LAST_COL   = 'I';

    // Indigo colour palette (matches the Library / Book Catalog UI)
    private const COLOR_BANNER_BG  = '6366F1'; // indigo-500
    private const COLOR_STRIP_BG   = 'EEF2FF'; // indigo-50
    private const COLOR_STRIP_TEXT = '4338CA'; // indigo-700
    private const COLOR_HEADER_BG  = '1F2937'; // gray-900
    private const COLOR_BORDER     = '6366F1'; // indigo outline
    private const COLOR_ROW_ALT    = 'F5F3FF'; // violet-50
    private const COLOR_MUTED      = '9CA3AF'; // gray-400

    private const COLUMNS = [
        ['label' => 'S/N',             'key' => 's/n',             'required' => false, 'width' => 6,  'notes' => 'Auto-filled — do not edit'],
        ['label' => 'Title',           'key' => 'title',           'required' => true,  'width' => 32, 'notes' => 'Full book title — e.g. Things Fall Apart'],
        ['label' => 'Author',          'key' => 'author',          'required' => true,  'width' => 24, 'notes' => 'Author\'s full name — e.g. Chinua Achebe'],
        ['label' => 'ISBN',            'key' => 'isbn',            'required' => false, 'width' => 18, 'notes' => 'e.g. 9780385474542'],
        ['label' => 'Category',        'key' => 'category',        'required' => false, 'width' => 18, 'notes' => 'e.g. Fiction, Science, History'],
        ['label' => 'Quantity',        'key' => 'quantity',        'required' => false, 'width' => 12, 'notes' => 'Number of copies (default: 1)'],
        ['label' => 'Shelf Location',  'key' => 'shelf_location',  'required' => false, 'width' => 16, 'notes' => 'e.g. B2, A1-Test'],
        ['label' => 'Publisher',       'key' => 'publisher',       'required' => false, 'width' => 22, 'notes' => 'e.g. Heinemann'],
        ['label' => 'Year Published',  'key' => 'year_published',  'required' => false, 'width' => 16, 'notes' => 'e.g. 1958'],
    ];

    public function __construct(private string $schoolName = '') {}

    public function array(): array { return []; }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $this->buildHeader($sheet);
                $this->buildDataRows($sheet);
                $this->lockHeaderRows($sheet);
                $this->addInstructionsSheet($sheet);
            },
        ];
    }

    private function buildHeader(Worksheet $sheet): void
    {
        $sheet->setShowGridlines(false);
        $lastCol = self::LAST_COL;

        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($this->schoolName ?: 'SCHOOL NAME'));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_BANNER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'Book Import Template');
        $sheet->getStyle('A2')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => self::COLOR_STRIP_TEXT]],
            'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_STRIP_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        $sheet->getRowDimension(3)->setRowHeight(8);

        foreach (self::COLUMNS as $i => $col) {
            $sheet->setCellValue(self::COLS[$i] . '4', $col['label']);
        }
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_HEADER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);

        foreach (self::COLUMNS as $i => $col) {
            if ($col['required']) {
                $sheet->getStyle(self::COLS[$i] . '4')->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_BANNER_BG]],
                ]);
            }
        }

        $sheet->freezePane('B' . self::DATA_START);

        foreach (self::COLUMNS as $i => $col) {
            $sheet->getColumnDimension(self::COLS[$i])->setWidth($col['width']);
        }
    }

    private function buildDataRows(Worksheet $sheet): void
    {
        $lastRow = self::DATA_START + self::DATA_ROWS - 1;
        $lastCol = self::LAST_COL;

        for ($i = 0; $i < self::DATA_ROWS; $i++) {
            $r = self::DATA_START + $i;

            $sheet->setCellValue("A{$r}", $i + 1);
            $sheet->getStyle("A{$r}")->applyFromArray([
                'font'      => ['color' => ['rgb' => self::COLOR_MUTED], 'size' => 9],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);

            // Default quantity (col F)
            $sheet->setCellValue("F{$r}", 1);
            $sheet->getStyle("F{$r}")->applyFromArray([
                'font'      => ['color' => ['rgb' => self::COLOR_MUTED]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_ROW_ALT]],
                ]);
            }

            $sheet->getRowDimension($r)->setRowHeight(18);
        }

        $sheet->getStyle("A4:{$lastCol}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']],
                'outline'    => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_BORDER]],
            ],
        ]);
    }

    private function lockHeaderRows(Worksheet $sheet): void
    {
        $lastRow = self::DATA_START + self::DATA_ROWS - 1;
        $lastCol = self::LAST_COL;

        $sheet->getProtection()->setSheet(true)->setPassword('');

        $sheet->getStyle('A' . self::DATA_START . ":{$lastCol}{$lastRow}")
            ->getProtection()
            ->setLocked(\PhpOffice\PhpSpreadsheet\Style\Protection::PROTECTION_UNPROTECTED);
    }

    private function addInstructionsSheet(Worksheet $dataSheet): void
    {
        $wb   = $dataSheet->getParent();
        $info = $wb->createSheet();
        $info->setTitle('Instructions');
        $info->setShowGridlines(false);
        $wb->setActiveSheetIndex(0);

        $info->fromArray([['Column', 'Required', 'Format / Notes']], null, 'A1');

        $rows = [];
        foreach (self::COLUMNS as $col) {
            $rows[] = [$col['label'], $col['required'] ? 'Yes ★' : '', $col['notes']];
        }
        foreach ($rows as $r => $data) {
            $info->fromArray([$data], null, 'A' . ($r + 2));
        }

        $totalRows = count($rows) + 1;

        $info->getStyle('A1:C1')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_BANNER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $info->getRowDimension(1)->setRowHeight(22);

        for ($r = 2; $r <= $totalRows; $r++) {
            if ($r % 2 === 0) {
                $info->getStyle("A{$r}:C{$r}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_ROW_ALT]],
                ]);
            }
            if (str_starts_with((string) $info->getCell("B{$r}")->getValue(), 'Yes')) {
                $info->getStyle("B{$r}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'DC2626']],
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'FEF2F2']],
                ]);
            }
            $info->getRowDimension($r)->setRowHeight(18);
        }

        $info->getColumnDimension('A')->setWidth(18);
        $info->getColumnDimension('B')->setWidth(12);
        $info->getColumnDimension('C')->setWidth(55);

        $info->getStyle("A1:C{$totalRows}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']],
                'outline'    => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => self::COLOR_BORDER]],
            ],
        ]);

        $noteRow = $totalRows + 2;
        $info->mergeCells("A{$noteRow}:C{$noteRow}");
        $info->setCellValue("A{$noteRow}", '★  Required columns must be filled for every row. Leave optional columns blank if unknown.');
        $info->getStyle("A{$noteRow}")->applyFromArray([
            'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '6B7280']],
        ]);
    }
}
