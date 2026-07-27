<?php

namespace App\Exports;

use App\Exports\Concerns\UsesThemeColors;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Protection;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ProtocolImportTemplate implements FromArray, WithEvents
{
    use UsesThemeColors;

    // Sheet layout:
    //   Row 1  — School name (merged A:O, theme-coloured banner)
    //   Row 2  — Subtitle / academic year info strip
    //   Row 3  — Spacer
    //   Row 4  — Human-readable column headers (dark row)
    //   Row 5+ — 100 empty data rows for entry

    private const DATA_START = 5;

    private const DATA_ROWS = 100;

    private const COLS = ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M', 'N', 'O'];

    private const LAST_COL = 'O';

    // Palette derived from the school's theme colour (school_primary_color())
    private const COLOR_HEADER_BG = '1F2937'; // gray-900

    private const COLOR_MUTED = '9CA3AF'; // gray-400

    private string $colorBanner;    // theme primary — banner + required headers

    private string $colorStrip;     // light tint — subtitle strip

    private string $colorStripText; // dark shade — subtitle text + group headers

    private string $colorBorder;    // theme primary — table outline

    private string $colorRowAlt;    // faint tint — alternate rows

    /**
     * Column definitions — single source of truth for both the sheet layout
     * and the Instructions tab.
     *
     * 'label'    — text shown in header row (row 4) and Instructions sheet.
     * 'key'      — lowercased value produced by normalizeImportRows() as the array key.
     * 'required' — flagged in red on the Instructions tab.
     * 'width'    — column width in characters.
     * 'notes'    — shown in the Instructions tab Notes column.
     */
    private const COLUMNS = [
        // ── Personal ──────────────────────────────────────────────────────
        ['label' => 'S/N',           'key' => 's/n',           'required' => false, 'width' => 6,  'notes' => 'Auto-filled — do not edit'],
        ['label' => 'Index Number',  'key' => 'index number',  'required' => true,  'width' => 22, 'notes' => 'Must be unique per school. e.g. GHSHS/2025/00123'],
        ['label' => 'Full Name',     'key' => 'full name',     'required' => true,  'width' => 32, 'notes' => 'UPPERCASE preferred — e.g. KOFI ATTA MENSAH'],
        ['label' => 'Gender',        'key' => 'gender',        'required' => true,  'width' => 13, 'notes' => 'Dropdown — Male  or  Female'],
        ['label' => 'Date of Birth', 'key' => 'date of birth', 'required' => false, 'width' => 16, 'notes' => 'Format: YYYY-MM-DD  e.g. 2007-05-12'],
        ['label' => 'Contact',       'key' => 'contact',       'required' => false, 'width' => 15, 'notes' => 'Student or guardian phone number'],
        ['label' => 'Day/Boarding',  'key' => 'day/boarding',  'required' => false, 'width' => 13, 'notes' => 'Dropdown — Day  or  Boarding  (default: Day)'],
        ['label' => 'Program',       'key' => 'program',       'required' => false, 'width' => 20, 'notes' => 'Must match a program name in the system'],
        ['label' => 'Basic School',  'key' => 'basic school',  'required' => false, 'width' => 26, 'notes' => 'Previous / feeder school name'],
        // ── Academic ──────────────────────────────────────────────────────
        ['label' => 'Exam Year',     'key' => 'exam year',     'required' => false, 'width' => 12, 'notes' => 'BECE year — e.g. 2024'],
        ['label' => 'Aggregate',     'key' => 'aggregate',     'required' => false, 'width' => 12, 'notes' => 'BECE aggregate (number 6–36)'],
        ['label' => 'Raw Score',     'key' => 'raw score',     'required' => false, 'width' => 12, 'notes' => 'Raw score if available'],
        // ── Geographic ────────────────────────────────────────────────────
        ['label' => 'Region',        'key' => 'region',        'required' => false, 'width' => 18, 'notes' => 'Region of origin — e.g. Greater Accra'],
        ['label' => 'District',      'key' => 'district',      'required' => false, 'width' => 18, 'notes' => 'District of origin — e.g. Ayawaso West'],
        ['label' => 'Nationality',   'key' => 'nationality',   'required' => false, 'width' => 15, 'notes' => 'Default: Ghanaian'],
    ];

    public function __construct(
        private string $schoolName = '',
        private string $yearName = '',
    ) {
        $theme = $this->themeColors();
        $this->colorBanner = $theme['banner'];
        $this->colorStrip = $theme['light'];
        $this->colorStripText = $theme['dark'];
        $this->colorBorder = $theme['banner'];
        $this->colorRowAlt = $theme['faint'];
    }

    public function array(): array
    {
        return [];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $this->buildHeader($sheet);
                $this->buildDataRows($sheet);
                $this->applyDropdowns($sheet);
                $this->lockHeaderRows($sheet);
                $this->addInstructionsSheet($sheet);
            },
        ];
    }

    // ── Rows 1–4: banner + headers ────────────────────────────────────────

    private function buildHeader(Worksheet $sheet): void
    {
        $sheet->setShowGridlines(false);
        $lastCol = self::LAST_COL;

        // Row 1 — school name banner
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($this->schoolName ?: 'SCHOOL NAME'));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->colorBanner]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        // Row 2 — subtitle / year info
        $sheet->mergeCells("A2:{$lastCol}2");
        $subtitle = 'Protocol / Headmaster\'s Nominated List';
        if ($this->yearName) {
            $subtitle .= '     |     Academic Year: '.$this->yearName;
        }
        $sheet->setCellValue('A2', $subtitle);
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => $this->colorStripText]],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->colorStrip]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // Row 3 — spacer
        $sheet->getRowDimension(3)->setRowHeight(8);

        // Row 4 — human-readable column headers
        foreach (self::COLUMNS as $i => $col) {
            $sheet->setCellValue(self::COLS[$i].'4', $col['label']);
        }
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_HEADER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);

        // Required columns (B Index Number, C Full Name, D Gender) get theme tint
        foreach (self::COLUMNS as $i => $col) {
            if ($col['required']) {
                $sheet->getStyle(self::COLS[$i].'4')->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->colorBanner]],
                ]);
            }
        }

        // Freeze panes: keep header row visible while scrolling
        $sheet->freezePane('B'.self::DATA_START);

        // Column widths
        foreach (self::COLUMNS as $i => $col) {
            $sheet->getColumnDimension(self::COLS[$i])->setWidth($col['width']);
        }
    }

    // ── Rows 5–104: empty data rows ───────────────────────────────────────

    private function buildDataRows(Worksheet $sheet): void
    {
        $lastRow = self::DATA_START + self::DATA_ROWS - 1;
        $lastCol = self::LAST_COL;

        for ($i = 0; $i < self::DATA_ROWS; $i++) {
            $r = self::DATA_START + $i;

            // S/N auto counter (col A)
            $sheet->setCellValue("A{$r}", $i + 1);
            $sheet->getStyle("A{$r}")->applyFromArray([
                'font' => ['color' => ['rgb' => self::COLOR_MUTED], 'size' => 9],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);

            // Default nationality (col O)
            $sheet->setCellValue("O{$r}", 'Ghanaian');
            $sheet->getStyle("O{$r}")->getFont()->setColor(new Color(self::COLOR_MUTED));

            // Alternate row tint
            if ($i % 2 === 1) {
                $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->colorRowAlt]],
                ]);
            }

            // Center: gender (D), day/boarding (G), exam year (J), aggregate (K), raw score (L)
            foreach (['D', 'G', 'J', 'K', 'L'] as $centreCol) {
                $sheet->getStyle("{$centreCol}{$r}")
                    ->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            // Date hint colour (E)
            $sheet->getStyle("E{$r}")->getFont()->setColor(new Color('374151'));

            $sheet->getRowDimension($r)->setRowHeight(18);
        }

        // Bordered block: header + all data rows
        $sheet->getStyle("A4:{$lastCol}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'E5E7EB'],
                ],
                'outline' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['rgb' => $this->colorBorder],
                ],
            ],
        ]);

        // Group academic columns (J–L) with the theme's dark shade on the header
        $sheet->getStyle('J4:L4')->applyFromArray([
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->colorStripText]],
        ]);

        // Group geographic columns (M–N) with a slightly different dark shade
        $sheet->getStyle('M4:N4')->applyFromArray([
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => '374151']],
        ]);
    }

    // ── Dropdowns for Gender (D) and Day/Boarding (G) ────────────────────

    private function applyDropdowns(Worksheet $sheet): void
    {
        $lastRow = self::DATA_START + self::DATA_ROWS - 1;

        for ($r = self::DATA_START; $r <= $lastRow; $r++) {
            // Gender (col D)
            $gv = $sheet->getCell("D{$r}")->getDataValidation();
            $gv->setType(DataValidation::TYPE_LIST)
                ->setErrorStyle(DataValidation::STYLE_INFORMATION)
                ->setAllowBlank(true)
                ->setShowDropDown(false)
                ->setFormula1('"Male,Female"')
                ->setShowErrorMessage(true)
                ->setErrorTitle('Invalid gender')
                ->setError('Please choose: Male  or  Female');

            // Day/Boarding (col G)
            $sv = $sheet->getCell("G{$r}")->getDataValidation();
            $sv->setType(DataValidation::TYPE_LIST)
                ->setErrorStyle(DataValidation::STYLE_INFORMATION)
                ->setAllowBlank(true)
                ->setShowDropDown(false)
                ->setFormula1('"Day,Boarding"')
                ->setShowErrorMessage(true)
                ->setErrorTitle('Invalid boarding status')
                ->setError('Please choose: Day  or  Boarding');
        }
    }

    // ── Lock header rows; unlock data cells ───────────────────────────────

    private function lockHeaderRows(Worksheet $sheet): void
    {
        $lastRow = self::DATA_START + self::DATA_ROWS - 1;
        $lastCol = self::LAST_COL;

        $sheet->getProtection()->setSheet(true)->setPassword('');

        // Unlock all data cells (A–O, rows 5+)
        $sheet->getStyle('A'.self::DATA_START.":{$lastCol}{$lastRow}")
            ->getProtection()
            ->setLocked(Protection::PROTECTION_UNPROTECTED);
    }

    // ── Instructions tab ─────────────────────────────────────────────────

    private function addInstructionsSheet(Worksheet $dataSheet): void
    {
        $wb = $dataSheet->getParent();
        $info = $wb->createSheet();
        $info->setTitle('Instructions');
        $info->setShowGridlines(false);

        // Make the data sheet active on open
        $wb->setActiveSheetIndex(0);

        // Header row
        $info->fromArray([['Column', 'Required', 'Format / Notes']], null, 'A1');

        // Data rows
        $rows = [];
        foreach (self::COLUMNS as $col) {
            $rows[] = [
                $col['label'],
                $col['required'] ? 'Yes ★' : '',
                $col['notes'],
            ];
        }
        foreach ($rows as $r => $data) {
            $info->fromArray([$data], null, 'A'.($r + 2));
        }

        $totalRows = count($rows) + 1;

        // Header style
        $info->getStyle('A1:C1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->colorBanner]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $info->getRowDimension(1)->setRowHeight(22);

        // Data rows: alternating tint + required highlight
        for ($r = 2; $r <= $totalRows; $r++) {
            if ($r % 2 === 0) {
                $info->getStyle("A{$r}:C{$r}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->colorRowAlt]],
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

        // Column widths
        $info->getColumnDimension('A')->setWidth(18);
        $info->getColumnDimension('B')->setWidth(12);
        $info->getColumnDimension('C')->setWidth(65);

        // Borders
        $info->getStyle("A1:C{$totalRows}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']],
                'outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => $this->colorBorder]],
            ],
        ]);

        // Legend note
        $noteRow = $totalRows + 2;
        $info->mergeCells("A{$noteRow}:C{$noteRow}");
        $info->setCellValue("A{$noteRow}", '★  Required columns must be filled for every row. Leave optional columns blank if unknown.');
        $info->getStyle("A{$noteRow}")->applyFromArray([
            'font' => ['italic' => true, 'size' => 9, 'color' => ['rgb' => '6B7280']],
        ]);
    }
}
