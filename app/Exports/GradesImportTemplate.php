<?php
namespace App\Exports;

use App\Services\GradingService;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Protection;

class GradesImportTemplate implements FromArray, WithEvents
{
    // Data rows layout:  [index_number, student_name]
    // Sheet layout:
    //   Row 1  — School name (merged A:F, green banner)
    //   Row 2  — Year | Term | Class | Subject info
    //   Row 3  — spacer
    //   Row 4  — Column headers
    //   Row 5+ — Data (S/N auto | index | name | score | score | remark formula)

    private const DATA_START = 5;

    public function __construct(
        private array  $rows       = [],
        private ?int   $classId    = null,
        private ?int   $subjectId  = null,
        private ?int   $termId     = null,
        private ?int   $yearId     = null,
        private string $schoolName  = '',
        private string $yearName    = '',
        private string $termName    = '',
        private string $className   = '',
        private string $subjectName = '',
        private int    $caWeight    = 30,
        private int    $examWeight  = 70,
        /** Assessment components (School::assessmentComponents()); [] = CA + exam columns. */
        private array  $components  = [],
    ) {}

    /** Score columns: [label, formula-term builder] in sheet order, from column D. */
    private function scoreColumns(): array
    {
        if ($this->components) {
            return array_map(function ($c) {
                $out = rtrim(rtrim(number_format($c['out_of'], 2, '.', ''), '0'), '.');
                return ['label' => "{$c['short']} (/{$out})", 'out_of' => $c['out_of'], 'weight' => $c['weight']];
            }, $this->components);
        }
        return [
            ['label' => "Class Score (/{$this->caWeight})", 'out_of' => null, 'weight' => null],
            ['label' => "Exam Score (/{$this->examWeight})", 'out_of' => null, 'weight' => null],
        ];
    }

    private static function col(int $i): string
    {
        return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($i + 1);
    }

    private function lastCol(): string
    {
        return self::col(3 + count($this->scoreColumns())); // S/N, index, name, scores…, remark
    }

    // Return empty — sheet is fully built in AfterSheet
    public function array(): array { return []; }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $this->buildHeader($sheet);
                $this->buildDataRows($sheet);
                $this->applyProtection($sheet);
                $this->addMetaSheet($sheet);
            },
        ];
    }

    // ── Header rows 1–4 ───────────────────────────────────────────────────

    private function buildHeader(Worksheet $sheet): void
    {
        // Hide default Excel gridlines so only explicitly-bordered cells show lines
        $sheet->setShowGridlines(false);

        // Row 1 — School name banner
        $last = $this->lastCol();
        $sheet->mergeCells("A1:{$last}1");
        $sheet->setCellValue('A1', strtoupper($this->schoolName ?: 'SCHOOL NAME'));
        $sheet->getStyle('A1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => '059669']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical'   => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(34);

        // Row 2 — Info strip
        $sheet->mergeCells("A2:{$last}2");
        $info = implode('     |     ', array_filter([
            $this->yearName    ? "Academic Year: {$this->yearName}"    : '',
            $this->termName    ? "Term: {$this->termName}"             : '',
            $this->className   ? "Class: {$this->className}"           : '',
            $this->subjectName ? "Subject: {$this->subjectName}"       : '',
        ]));
        $sheet->setCellValue('A2', $info);
        $sheet->getStyle('A2')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '065F46']],
            'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => 'D1FAE5']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical'   => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(22);

        // Row 3 — spacer
        $sheet->getRowDimension(3)->setRowHeight(8);

        // Row 4 — Column headers
        $headers = array_merge(
            ['S/N', 'Index Number', 'Student Name'],
            array_column($this->scoreColumns(), 'label'),
            ['Remark']
        );
        foreach ($headers as $i => $label) {
            $sheet->setCellValue(self::col($i) . '4', $label);
        }
        $sheet->getStyle("A4:{$last}4")->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => 'solid', 'startColor' => ['rgb' => '1F2937']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER,
                            'vertical'   => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(20);

        // Column widths
        $sheet->getColumnDimension('A')->setWidth(7);
        $sheet->getColumnDimension('B')->setWidth(20);
        $sheet->getColumnDimension('C')->setWidth(30);
        foreach ($this->scoreColumns() as $k => $_) {
            $sheet->getColumnDimension(self::col(3 + $k))->setWidth(18);
        }
        $sheet->getColumnDimension($last)->setWidth(20);
        $sheet->getStyle("A4:{$last}4")->getAlignment()->setWrapText(true);
    }

    // ── Data rows (row 5 onward) ──────────────────────────────────────────

    private function buildDataRows(Worksheet $sheet): void
    {
        if (empty($this->rows)) {
            return;
        }

        $gradeScale    = GradingService::getGradeScale();
        $cols          = $this->scoreColumns();
        $last          = $this->lastCol();
        $firstScore    = self::col(3);
        $lastScore     = self::col(2 + count($cols));
        $remarkFormula = function ($r) use ($gradeScale, $cols) {
            // Total = plain sum (CA + exam) or each part scaled to its weight.
            $terms = [];
            foreach ($cols as $k => $c) {
                $cell = self::col(3 + $k) . $r;
                $terms[] = $c['out_of'] ? "{$cell}/{$c['out_of']}*{$c['weight']}" : $cell;
            }
            $t = '(' . implode('+', $terms) . ')';
            $formula = "=IF({$t}=0,\"\",";
            foreach ($gradeScale as $scale) {
                $formula .= "IF({$t}>={$scale['min']},\"{$scale['remark']}\",";
            }
            $formula .= "\"Fail\"" . str_repeat(')', count($gradeScale) + 1);
            return $formula;
        };

        foreach ($this->rows as $i => $row) {
            $r = self::DATA_START + $i;

            $sheet->setCellValue("A{$r}", $i + 1);          // S/N
            $sheet->setCellValue("B{$r}", $row[0] ?? '');   // index_number
            $sheet->setCellValue("C{$r}", $row[1] ?? '');   // student_name
            // Score columns left empty — user fills scores
            $sheet->setCellValue("{$last}{$r}", $remarkFormula($r)); // auto remark

            // Alternating row background
            if ($i % 2 === 1) {
                $sheet->getStyle("A{$r}:{$last}{$r}")->applyFromArray([
                    'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'F9FAFB']],
                ]);
            }

            // Center S/N, scores, remark
            $sheet->getStyle("A{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("{$firstScore}{$r}:{$last}{$r}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            // Remark: italic + gray
            $sheet->getStyle("{$last}{$r}")->applyFromArray([
                'font' => ['italic' => true, 'color' => ['rgb' => '6B7280']],
            ]);
        }

        $lastRow = self::DATA_START + count($this->rows) - 1;

        // Borders on data block only (header row + data rows)
        $sheet->getStyle("A4:{$last}{$lastRow}")->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'E5E7EB'],
                ],
                'outline' => [
                    'borderStyle' => Border::BORDER_MEDIUM,
                    'color'       => ['rgb' => '059669'],
                ],
            ],
        ]);
    }

    // ── Sheet protection ──────────────────────────────────────────────────

    private function applyProtection(Worksheet $sheet): void
    {
        if (empty($this->rows)) return;

        $lastRow = self::DATA_START + count($this->rows) - 1;

        $sheet->getProtection()->setSheet(true)->setPassword('');

        // Only the score columns are editable
        $sheet->getStyle(self::col(3) . self::DATA_START . ':' . self::col(2 + count($this->scoreColumns())) . $lastRow)
            ->getProtection()
            ->setLocked(Protection::PROTECTION_UNPROTECTED);
    }

    // ── Hidden metadata sheet ─────────────────────────────────────────────

    private function addMetaSheet(Worksheet $sheet): void
    {
        $signature = hash_hmac(
            'sha256',
            implode('|', [$this->classId, $this->subjectId, $this->termId, $this->yearId]),
            config('app.key')
        );

        $workbook  = $sheet->getParent();
        $metaSheet = $workbook->createSheet();
        $metaSheet->setTitle('_meta');
        $metaSheet->fromArray([
            ['class_id',         $this->classId],
            ['subject_id',       $this->subjectId],
            ['term_id',          $this->termId],
            ['academic_year_id', $this->yearId],
            ['signature',        $signature],
        ]);
        $metaSheet->setSheetState(Worksheet::SHEETSTATE_VERYHIDDEN);
    }
}
