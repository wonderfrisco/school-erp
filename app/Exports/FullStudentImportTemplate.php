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

class FullStudentImportTemplate implements FromArray, WithEvents
{
    use UsesThemeColors;

    // Sheet layout:
    //   Row 1  — School name (merged A:Z, theme-coloured banner)
    //   Row 2  — Subtitle / "Full Student Import Template"
    //   Row 3  — Column headers (machine-readable field names, dark row)
    //   Row 4+ — 100 empty data rows for entry

    private const DATA_START = 4;

    private const DATA_ROWS = 100;

    private const LAST_COL = 'Z';

    private const COLS = [
        'A', 'B', 'C', 'D', 'E', 'F', 'G', 'H', 'I', 'J', 'K', 'L', 'M',
        'N', 'O', 'P', 'Q', 'R', 'S', 'T', 'U', 'V', 'W', 'X', 'Y', 'Z',
    ];

    // Palette derived from the school's theme colour (school_primary_color())
    private const COLOR_HEADER_BG = '1F2937'; // gray-900

    private const COLOR_MUTED = '9CA3AF'; // gray-400

    private string $colorBanner;    // theme primary — banner

    private string $colorStrip;     // light tint — subtitle strip

    private string $colorStripText; // dark shade — subtitle text

    private string $colorBorder;    // theme primary — table outline

    private string $colorRowAlt;    // faint tint — alternate rows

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

    // ── Row 1–3: banner + headers ─────────────────────────────────────────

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

        // Row 2 — subtitle
        $sheet->mergeCells("A2:{$lastCol}2");
        $subtitle = 'Full Student Import / Migration Template';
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

        // Row 3 — field-name headers
        $headers = [
            'sn',                   // A — visual serial number only
            'index_number',         // B — required
            'full_name',            // C — required
            'gender',               // D — required  (dropdown: male / female)
            'date_of_birth',        // E
            'contact',              // F
            'email',                // G
            'status',               // H  (dropdown: Day / Boarding)
            'program',              // I
            'nationality',          // J
            'religion',             // K
            'hometown',             // L
            'residential_address',  // M
            'class',                // N
            'stream',               // O
            'house',                // P
            'admission_date',       // Q
            'admission_status',     // R  (dropdown)
            'is_active',            // S  (dropdown: yes / no)
            'is_protocol',          // T  (dropdown: yes / no)
            'basic_school',         // U
            'guardian_name',        // V
            'guardian_contact',     // W
            'guardian_relationship', // X
            'guardian_email',       // Y
            'guardian_occupation',  // Z
        ];
        foreach ($headers as $i => $key) {
            $sheet->setCellValue(self::COLS[$i].'3', $key);
        }
        $sheet->getStyle("A3:{$lastCol}3")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => self::COLOR_HEADER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(20);

        // Freeze panes at A4 so headers stay visible while scrolling
        $sheet->freezePane('B4');

        // Column widths
        $sheet->getColumnDimension('A')->setWidth(6);    // sn
        $sheet->getColumnDimension('B')->setWidth(24);   // index_number
        $sheet->getColumnDimension('C')->setWidth(32);   // full_name
        $sheet->getColumnDimension('D')->setWidth(12);   // gender
        $sheet->getColumnDimension('E')->setWidth(16);   // date_of_birth
        $sheet->getColumnDimension('F')->setWidth(14);   // contact
        $sheet->getColumnDimension('G')->setWidth(24);   // email
        $sheet->getColumnDimension('H')->setWidth(12);   // status
        $sheet->getColumnDimension('I')->setWidth(22);   // program
        $sheet->getColumnDimension('J')->setWidth(14);   // nationality
        $sheet->getColumnDimension('K')->setWidth(13);   // religion
        $sheet->getColumnDimension('L')->setWidth(18);   // hometown
        $sheet->getColumnDimension('M')->setWidth(22);   // residential_address
        $sheet->getColumnDimension('N')->setWidth(14);   // class
        $sheet->getColumnDimension('O')->setWidth(14);   // stream
        $sheet->getColumnDimension('P')->setWidth(16);   // house
        $sheet->getColumnDimension('Q')->setWidth(16);   // admission_date
        $sheet->getColumnDimension('R')->setWidth(16);   // admission_status
        $sheet->getColumnDimension('S')->setWidth(11);   // is_active
        $sheet->getColumnDimension('T')->setWidth(12);   // is_protocol
        $sheet->getColumnDimension('U')->setWidth(28);   // basic_school
        $sheet->getColumnDimension('V')->setWidth(24);   // guardian_name
        $sheet->getColumnDimension('W')->setWidth(16);   // guardian_contact
        $sheet->getColumnDimension('X')->setWidth(20);   // guardian_relationship
        $sheet->getColumnDimension('Y')->setWidth(26);   // guardian_email
        $sheet->getColumnDimension('Z')->setWidth(18);   // guardian_occupation
    }

    // ── Rows 4–103: empty data rows ───────────────────────────────────────

    private function buildDataRows(Worksheet $sheet): void
    {
        $lastRow = self::DATA_START + self::DATA_ROWS - 1;

        for ($i = 0; $i < self::DATA_ROWS; $i++) {
            $r = self::DATA_START + $i;

            // S/N auto counter
            $sheet->setCellValue("A{$r}", $i + 1);
            $sheet->getStyle("A{$r}")->applyFromArray([
                'font' => ['color' => ['rgb' => self::COLOR_MUTED]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);

            // Sensible defaults
            $sheet->setCellValue("J{$r}", 'Ghanaian');
            $sheet->getStyle("J{$r}")->getFont()->setColor(new Color(self::COLOR_MUTED));

            $sheet->setCellValue("R{$r}", 'admitted');
            $sheet->getStyle("R{$r}")->getFont()->setColor(new Color(self::COLOR_MUTED));

            $sheet->setCellValue("S{$r}", 'yes');
            $sheet->getStyle("S{$r}")->getFont()->setColor(new Color(self::COLOR_MUTED));

            $sheet->setCellValue("T{$r}", 'no');
            $sheet->getStyle("T{$r}")->getFont()->setColor(new Color(self::COLOR_MUTED));

            // Alternate row tint
            if ($i % 2 === 1) {
                $sheet->getStyle("A{$r}:Z{$r}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->colorRowAlt]],
                ]);
            }

            // Centre dropdown columns
            foreach (['D', 'H', 'R', 'S', 'T'] as $col) {
                $sheet->getStyle("{$col}{$r}")
                    ->getAlignment()
                    ->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }
        }

        // Bordered block: header row + all data rows
        $sheet->getStyle("A3:Z{$lastRow}")->applyFromArray([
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
    }

    // ── Dropdowns ─────────────────────────────────────────────────────────

    private function applyDropdowns(Worksheet $sheet): void
    {
        $lastRow = self::DATA_START + self::DATA_ROWS - 1;

        for ($r = self::DATA_START; $r <= $lastRow; $r++) {
            // Gender — D
            $this->addDropdown($sheet, "D{$r}", '"male,female"', 'Invalid gender', 'Choose: male  or  female');

            // Status — H
            $this->addDropdown($sheet, "H{$r}", '"Day,Boarding"', 'Invalid status', 'Choose: Day  or  Boarding');

            // Admission status — R
            $this->addDropdown($sheet, "R{$r}", '"imported,form_pending,form_completed,documents_uploaded,admitted"',
                'Invalid admission status', 'Leave blank to default to admitted');

            // is_active — S
            $this->addDropdown($sheet, "S{$r}", '"yes,no"', 'Invalid value', 'Choose: yes  or  no');

            // is_protocol — T
            $this->addDropdown($sheet, "T{$r}", '"yes,no"', 'Invalid value', 'Choose: yes  or  no');
        }
    }

    private function addDropdown(
        Worksheet $sheet,
        string $cell,
        string $formula,
        string $errorTitle,
        string $errorMsg
    ): void {
        $dv = $sheet->getCell($cell)->getDataValidation();
        $dv->setType(DataValidation::TYPE_LIST)
            ->setErrorStyle(DataValidation::STYLE_INFORMATION)
            ->setAllowBlank(true)
            ->setShowDropDown(false)
            ->setFormula1($formula)
            ->setShowErrorMessage(true)
            ->setErrorTitle($errorTitle)
            ->setError($errorMsg);
    }

    // ── Lock banner + header rows ──────────────────────────────────────────

    private function lockHeaderRows(Worksheet $sheet): void
    {
        $lastRow = self::DATA_START + self::DATA_ROWS - 1;

        $sheet->getProtection()->setSheet(true)->setPassword('');

        // Unlock all data cells (B–Z, rows 4+)
        $sheet->getStyle('B'.self::DATA_START.":Z{$lastRow}")
            ->getProtection()
            ->setLocked(Protection::PROTECTION_UNPROTECTED);
    }

    // ── Second tab: human-readable instructions ───────────────────────────

    private function addInstructionsSheet(Worksheet $sheet): void
    {
        $wb = $sheet->getParent();
        $info = $wb->createSheet();
        $info->setTitle('Instructions');
        $info->setShowGridlines(false);

        $rows = [
            ['Column', 'Header key', 'Required', 'Format / Notes'],
            ['S/N',                   'sn',                    'No',  'Auto-filled — do not edit'],
            ['Index Number',          'index_number',          'Yes', 'Must be unique. e.g. GHSHS/2025/00001'],
            ['Full Name',             'full_name',             'Yes', 'UPPERCASE — e.g. KOFI ATTA MENSAH'],
            ['Gender',                'gender',                'Yes', 'Dropdown — male  or  female'],
            ['Date of Birth',         'date_of_birth',         'No',  'Format: YYYY-MM-DD  e.g. 2007-05-12'],
            ['Contact',               'contact',               'No',  'Student or guardian phone number'],
            ['Email',                 'email',                 'No',  'Student email address'],
            ['Day/Boarding',          'status',                'No',  'Dropdown — Day  or  Boarding  (default: Day)'],
            ['Program',               'program',               'No',  'Must match a program name in the system'],
            ['Nationality',           'nationality',           'No',  'Default: Ghanaian'],
            ['Religion',              'religion',              'No',  'e.g. Christian, Muslim, Traditional'],
            ['Home Town',             'hometown',              'No',  'Student\'s home town'],
            ['Residential Address',   'residential_address',   'No',  'Student\'s current address'],
            ['Class',                 'class',                 'No',  'Must match a class name in the system'],
            ['Stream',                'stream',                'No',  'Must match a stream name in the system'],
            ['House',                 'house',                 'No',  'Must match a house name in the system'],
            ['Admission Date',        'admission_date',        'No',  'Format: YYYY-MM-DD'],
            ['Admission Status',      'admission_status',      'No',  'Dropdown — imported / form_pending / form_completed / documents_uploaded / admitted  (default: admitted)'],
            ['Is Active',             'is_active',             'No',  'Dropdown — yes  or  no  (default: yes)'],
            ['Is Protocol',           'is_protocol',           'No',  'Dropdown — yes  or  no  (default: no)'],
            ['Basic School',          'basic_school',          'No',  'Previous / feeder school name'],
            ['Guardian Name',         'guardian_name',         'No',  'Full name of parent/guardian'],
            ['Guardian Contact',      'guardian_contact',      'No',  'Parent/guardian phone number'],
            ['Guardian Relationship', 'guardian_relationship', 'No',  'e.g. Father, Mother, Uncle'],
            ['Guardian Email',        'guardian_email',        'No',  'Parent/guardian email address'],
            ['Guardian Occupation',   'guardian_occupation',   'No',  'Parent/guardian occupation'],
        ];

        foreach ($rows as $r => $cols) {
            $info->fromArray([$cols], null, 'A'.($r + 1));
        }

        // Header row style
        $info->getStyle('A1:D1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->colorBanner]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $info->getRowDimension(1)->setRowHeight(22);

        // Alternating rows
        for ($r = 2; $r <= count($rows); $r++) {
            if ($r % 2 === 0) {
                $info->getStyle("A{$r}:D{$r}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->colorRowAlt]],
                ]);
            }
        }

        // Required column highlight
        for ($r = 2; $r <= count($rows); $r++) {
            if ($info->getCell("C{$r}")->getValue() === 'Yes') {
                $info->getStyle("C{$r}")->applyFromArray([
                    'font' => ['bold' => true, 'color' => ['rgb' => 'DC2626']],
                ]);
            }
        }

        // Column widths
        $info->getColumnDimension('A')->setWidth(22);
        $info->getColumnDimension('B')->setWidth(24);
        $info->getColumnDimension('C')->setWidth(12);
        $info->getColumnDimension('D')->setWidth(58);

        // Borders
        $lastRow = count($rows);
        $info->getStyle("A1:D{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']],
                'outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => $this->colorBorder]],
            ],
        ]);
    }
}
