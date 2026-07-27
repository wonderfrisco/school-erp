<?php

namespace App\Exports;

use App\Exports\Concerns\UsesThemeColors;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StudentsExport implements FromArray, WithEvents, WithTitle
{
    use UsesThemeColors;

    // Sheet layout mirrors HouseStudentsExport / ClassStudentsExport:
    //   Row 1  — School name banner (school theme colour)
    //   Row 2  — List meta strip (light theme tint)
    //   Row 3  — Spacer
    //   Row 4  — Column headers (dark row)
    //   Row 5+ — Student data rows

    private const DATA_START = 5;

    private const HEADER_BG = '1F2937';

    private const MUTED = '9CA3AF';

    private string $bannerBg;

    private string $stripBg;

    private string $stripText;

    private string $rowAlt;

    private string $border;

    public function __construct(
        private Collection $students,
        private string $mode = 'slim',
        private string $schoolName = ''
    ) {
        $theme = $this->themeColors();
        $this->bannerBg = $theme['banner'];
        $this->stripBg = $theme['light'];
        $this->stripText = $theme['dark'];
        $this->rowAlt = $theme['faint'];
        $this->border = $theme['banner'];
    }

    public function array(): array
    {
        return [];
    }

    public function title(): string
    {
        return $this->mode === 'full' ? 'Admitted Students' : 'Students';
    }

    // ── Column definitions ──────────────────────────────────────────────────

    private function columns(): array
    {
        return $this->mode === 'full' ? $this->fullColumns() : $this->slimColumns();
    }

    private function lastCol(): string
    {
        return Coordinate::stringFromColumnIndex(count($this->columns()));
    }

    private function slimColumns(): array
    {
        return [
            ['label' => 'S/N',            'width' => 6],
            ['label' => 'Index Number',   'width' => 18],
            ['label' => 'Name',           'width' => 28],
            ['label' => 'Gender',         'width' => 10],
            ['label' => 'Programme',      'width' => 20],
            ['label' => 'Status',         'width' => 18],
            ['label' => 'Basic School',   'width' => 26],
            ['label' => 'Aggregate',      'width' => 11],
            ['label' => 'Raw Score',      'width' => 11],
            ['label' => 'Parent Contact', 'width' => 18],
        ];
    }

    private function fullColumns(): array
    {
        return [
            ['label' => 'S/N',             'width' => 6],
            ['label' => 'Index Number',    'width' => 18],
            ['label' => 'Full Name',       'width' => 28],
            ['label' => 'Gender',          'width' => 10],
            ['label' => 'Programme',       'width' => 20],
            ['label' => 'Class',           'width' => 16],
            ['label' => 'House',           'width' => 22],
            ['label' => 'Day/Boarding',    'width' => 16],
            ['label' => 'Date of Birth',   'width' => 14],
            ['label' => 'Place of Birth',  'width' => 18],
            ['label' => 'Hometown',        'width' => 16],
            ['label' => 'Nationality',     'width' => 14],
            ['label' => 'Religion',        'width' => 14],
            ['label' => 'Contact',         'width' => 16],
            ['label' => 'Email',           'width' => 24],
            ['label' => 'Aggregate',       'width' => 11],
            ['label' => 'Raw Score',       'width' => 11],
            ['label' => 'Basic School',    'width' => 26],
            ['label' => 'P1 Name',         'width' => 24],
            ['label' => 'P1 Relationship', 'width' => 16],
            ['label' => 'P1 Phone',        'width' => 16],
            ['label' => 'P1 Email',        'width' => 24],
            ['label' => 'P1 Occupation',   'width' => 18],
            ['label' => 'P1 Hometown',     'width' => 18],
            ['label' => 'P2 Name',         'width' => 24],
            ['label' => 'P2 Relationship', 'width' => 16],
            ['label' => 'P2 Phone',        'width' => 16],
            ['label' => 'P2 Email',        'width' => 24],
            ['label' => 'P2 Occupation',   'width' => 18],
            ['label' => 'P2 Hometown',     'width' => 18],
        ];
    }

    // ── Row data ─────────────────────────────────────────────────────────────

    private function rowData($s, int $i): array
    {
        if ($this->mode !== 'full') {
            return [
                $i + 1,
                $s->index_number,
                $s->full_name,
                ucfirst($s->gender),
                $s->program?->name ?? '',
                ucwords(str_replace('_', ' ', $s->admission_status ?? '')),
                $s->basic_school ?? '',
                $s->aggregate ?? '',
                $s->raw_score ?? '',
                optional($s->guardians->first())->phone_number ?? $s->contact ?? '',
            ];
        }

        $p1 = $s->guardians->where('priority', 'primary')->first() ?? $s->guardians->get(0);
        $p2 = $s->guardians->where('priority', 'secondary')->first() ?? $s->guardians->get(1);
        $pending = $s->status === 'Boarding' && $s->is_full ? ' (Pending)' : '';

        return [
            $i + 1,
            $s->index_number,
            $s->full_name,
            ucfirst($s->gender),
            $s->program?->name ?? '',
            $s->class?->name ?? '',
            ($s->house?->name ?? '').$pending,
            ucfirst($s->status ?? '').$pending,
            $s->date_of_birth?->format('d/m/Y') ?? '',
            $s->place_of_birth ?? '',
            $s->hometown ?? '',
            $s->nationality ?? '',
            $s->religion ?? '',
            $s->contact ?? '',
            $s->email ?? '',
            $s->aggregate ?? '',
            $s->raw_score ?? '',
            $s->basic_school ?? '',
            $p1?->name ?? '',
            $p1?->relationship ?? '',
            $p1?->phone_number ?? '',
            $p1?->email ?? '',
            $p1?->occupation ?? '',
            $p1?->hometown ?? '',
            $p2?->name ?? '',
            $p2?->relationship ?? '',
            $p2?->phone_number ?? '',
            $p2?->email ?? '',
            $p2?->occupation ?? '',
            $p2?->hometown ?? '',
        ];
    }

    // ── Events ────────────────────────────────────────────────────────────

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $this->buildHeader($sheet);
                $this->buildDataRows($sheet);
            },
        ];
    }

    // ── Rows 1–4: school banner + meta strip + headers ─────────────────────

    private function buildHeader(Worksheet $sheet): void
    {
        $sheet->setShowGridlines(false);
        $columns = $this->columns();
        $lastCol = $this->lastCol();

        // Row 1 — school name banner
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($this->schoolName ?: 'SCHOOL NAME'));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->bannerBg]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        // Row 2 — list title + meta strip
        $sheet->mergeCells("A2:{$lastCol}2");
        $title = $this->mode === 'full' ? 'Admitted Students' : 'Student List';
        $subtitle = strtoupper($title)
                  .'     |     Total: '.$this->students->count()
                  .'     |     Exported: '.now()->format('d M Y');
        $sheet->setCellValue('A2', $subtitle);
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => $this->stripText]],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->stripBg]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // Row 3 — spacer
        $sheet->getRowDimension(3)->setRowHeight(8);

        // Row 4 — column headers (always dark for contrast)
        foreach ($columns as $i => $col) {
            $colLetter = Coordinate::stringFromColumnIndex($i + 1);
            $sheet->setCellValue("{$colLetter}4", $col['label']);
            $sheet->getColumnDimension($colLetter)->setWidth($col['width']);
        }
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => self::HEADER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);

        // Freeze panes: keep header row visible while scrolling
        $sheet->freezePane('B'.self::DATA_START);
    }

    // ── Rows 5+: student data ─────────────────────────────────────────────

    private function buildDataRows(Worksheet $sheet): void
    {
        $lastCol = $this->lastCol();
        $students = $this->students->values();
        $rowCount = $students->count();

        foreach ($students as $i => $s) {
            $r = self::DATA_START + $i;
            $data = $this->rowData($s, $i);

            foreach ($data as $ci => $value) {
                $colLetter = Coordinate::stringFromColumnIndex($ci + 1);
                $sheet->setCellValue("{$colLetter}{$r}", $value);
            }

            // S/N — muted, centered
            $sheet->getStyle("A{$r}")->applyFromArray([
                'font' => ['color' => ['rgb' => self::MUTED], 'size' => 9],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);

            // Index number — monospace
            $sheet->getStyle("B{$r}")->getFont()->setName('Courier New')->setSize(9);

            // Centre the Gender column (D in both modes)
            $sheet->getStyle("D{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Alternating row tint (theme colour, lightly blended)
            if ($i % 2 === 1) {
                $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->rowAlt]],
                ]);
            }

            $sheet->getRowDimension($r)->setRowHeight(18);
        }

        // Empty-result placeholder
        if ($rowCount === 0) {
            $sheet->mergeCells('A'.self::DATA_START.":{$lastCol}".self::DATA_START);
            $sheet->setCellValue('A'.self::DATA_START, 'No students match the selected filters.');
            $sheet->getStyle('A'.self::DATA_START)->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => self::MUTED]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);
            $rowCount = 1;
        }

        $lastRow = self::DATA_START + $rowCount - 1;

        // Outer border (theme colour) + inner thin grid
        $sheet->getStyle("A4:{$lastCol}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'E5E7EB'],
                ],
                'outline' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color' => ['rgb' => $this->border],
                ],
            ],
        ]);
    }
}
