<?php

namespace App\Exports;

use App\Models\SchoolClass;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ClassStudentsExport implements FromArray, WithEvents
{
    // Layout mirrors HouseStudentsExport / ProtocolImportTemplate:
    //   Row 1  — School name banner (level colour)
    //   Row 2  — Class name + meta strip (light level tint)
    //   Row 3  — Spacer
    //   Row 4  — Column headers (dark row)
    //   Row 5+ — Student data rows

    private const DATA_START = 5;

    private const COLUMNS = [
        ['label' => 'S/N',              'width' => 6],
        ['label' => 'Index Number',     'width' => 22],
        ['label' => 'Full Name',        'width' => 34],
        ['label' => 'Gender',           'width' => 12],
        ['label' => 'Day/Boarding',     'width' => 14],
        ['label' => 'Guardian Contact', 'width' => 20],
    ];

    private const COLS = ['A', 'B', 'C', 'D', 'E', 'F'];

    private const LAST_COL = 'F';

    private const HEADER_BG = '1F2937';

    private const MUTED = '9CA3AF';

    private string $bannerBg;

    private string $bannerText;

    private string $stripBg;

    private string $stripText;

    private string $rowAlt;

    private string $border;

    public function __construct(
        private Collection $students,
        private SchoolClass $class,
        private string $schoolName = '',
    ) {
        $this->resolveColors();
    }

    // ── Colour helpers (themed by the class's level) ──────────────────────────

    private function resolveColors(): void
    {
        $hex = $this->class->levelHex(); // already a 6-char hex, no '#'

        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));

        $lum = (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255;

        $this->bannerBg = strtoupper($hex);
        $this->bannerText = $lum > 0.55 ? '1F2937' : 'FFFFFF';
        $this->border = strtoupper($hex);

        $this->stripBg = strtoupper(sprintf('%02X%02X%02X',
            (int) round($r + (255 - $r) * 0.88),
            (int) round($g + (255 - $g) * 0.88),
            (int) round($b + (255 - $b) * 0.88)
        ));

        $this->stripText = strtoupper(sprintf('%02X%02X%02X',
            (int) round($r * 0.4),
            (int) round($g * 0.4),
            (int) round($b * 0.4)
        ));

        $this->rowAlt = strtoupper(sprintf('%02X%02X%02X',
            (int) round($r + (255 - $r) * 0.92),
            (int) round($g + (255 - $g) * 0.92),
            (int) round($b + (255 - $b) * 0.92)
        ));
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
            },
        ];
    }

    // ── Rows 1–4 ──────────────────────────────────────────────────────────────

    private function buildHeader(Worksheet $sheet): void
    {
        $sheet->setShowGridlines(false);
        $lastCol = self::LAST_COL;

        // Row 1 — school name banner
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', strtoupper($this->schoolName ?: 'SCHOOL NAME'));
        $sheet->getStyle('A1')->applyFromArray([
            'font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => $this->bannerText]],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->bannerBg]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        // Row 2 — class meta strip
        $sheet->mergeCells("A2:{$lastCol}2");
        $enrolled = $this->students->count();
        $capacity = $this->class->capacity ?? 0;
        $level = strtoupper($this->class->level ?? '');
        $subtitle = strtoupper($this->class->name)
                  .($level ? "     |     {$level}" : '')
                  ."     |     Enrolled: {$enrolled}  /  Capacity: {$capacity}"
                  .'     |     Exported: '.now()->format('d M Y');
        $sheet->setCellValue('A2', $subtitle);
        $sheet->getStyle('A2')->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => $this->stripText]],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->stripBg]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // Row 3 — spacer
        $sheet->getRowDimension(3)->setRowHeight(8);

        // Row 4 — headers
        foreach (self::COLUMNS as $i => $col) {
            $sheet->setCellValue(self::COLS[$i].'4', $col['label']);
        }
        $sheet->getStyle("A4:{$lastCol}4")->applyFromArray([
            'font' => ['bold' => true, 'size' => 9, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => self::HEADER_BG]],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(22);

        $sheet->freezePane('B'.self::DATA_START);

        foreach (self::COLUMNS as $i => $col) {
            $sheet->getColumnDimension(self::COLS[$i])->setWidth($col['width']);
        }
    }

    // ── Rows 5+ ─────────────────────────────────────────────────────────────

    private function buildDataRows(Worksheet $sheet): void
    {
        $lastCol = self::LAST_COL;
        $rowCount = $this->students->count();

        foreach ($this->students->values() as $i => $student) {
            $r = self::DATA_START + $i;

            $sheet->setCellValue("A{$r}", $i + 1);
            $sheet->getStyle("A{$r}")->applyFromArray([
                'font' => ['color' => ['rgb' => self::MUTED], 'size' => 9],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ]);

            $sheet->setCellValue("B{$r}", $student->index_number);
            $sheet->setCellValue("C{$r}", $student->full_name);
            $sheet->setCellValue("D{$r}", ucfirst($student->gender ?? ''));
            $pending = $student->status === 'Boarding' && $student->is_full ? ' (Pending)' : '';
            $sheet->setCellValue("E{$r}", ($student->status ?? '').$pending);
            $guardian = $student->guardians->firstWhere('priority', 'primary')
                     ?? $student->guardians->first();
            $sheet->setCellValue("F{$r}", $guardian?->phone_number ?? '');

            $sheet->getStyle("B{$r}")->getFont()->setName('Courier New')->setSize(9);

            foreach (['A', 'D', 'E'] as $c) {
                $sheet->getStyle("{$c}{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            }

            if ($i % 2 === 1) {
                $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => $this->rowAlt]],
                ]);
            }

            $sheet->getRowDimension($r)->setRowHeight(18);
        }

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

        $sheet->getStyle("A4:{$lastCol}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E5E7EB']],
                'outline' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => $this->border]],
            ],
        ]);
    }
}
