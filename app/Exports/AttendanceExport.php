<?php

namespace App\Exports;

use App\Models\{SchoolClass, Student, Term};
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AttendanceExport implements
    FromCollection,
    WithHeadings,
    WithMapping,
    WithStyles,
    ShouldAutoSize,
    WithTitle,
    WithEvents
{
    private Collection $dates;
    private Collection $students;
    private array      $map;   // [student_id][date_str] => status char

    public function __construct(
        private readonly SchoolClass $class,
        private readonly Term        $term,
    ) {
        $this->prepare();
    }

    private function prepare(): void
    {
        $records = DB::table('attendances')
            ->where('class_id', $this->class->id)
            ->where('term_id', $this->term->id)
            ->where('attendee_type', 'student')
            ->where('period', 0)
            ->orderBy('date')
            ->get(['student_id', 'date', 'status']);

        $this->dates = $records->pluck('date')->unique()->sort()->map(
            fn($d) => Carbon::parse($d)->format('Y-m-d')
        )->values();

        foreach ($records as $r) {
            $this->map[$r->student_id][Carbon::parse($r->date)->format('Y-m-d')] =
                strtoupper(substr($r->status, 0, 1));
        }

        $termYear = $this->term->academic_year_id ?? null;
        $this->students = Student::where('is_active', true)
            ->where(fn($q) => $q
                ->whereHas('enrolments', fn($e) => $e
                    ->where('class_id', $this->class->id)
                    ->where('academic_year_id', $termYear)
                )
                ->orWhere('class_id', $this->class->id)
            )
            ->orderBy('full_name')
            ->get();
    }

    public function collection(): Collection
    {
        return $this->students;
    }

    public function headings(): array
    {
        $heads = ['#', 'Student Name', 'Index No.'];
        foreach ($this->dates as $d) {
            $heads[] = Carbon::parse($d)->format('d/m');
        }
        $heads[] = 'Present';
        $heads[] = 'Absent';
        $heads[] = 'Late';
        $heads[] = 'Excused';
        $heads[] = '% Present';
        return $heads;
    }

    public function map($student): array
    {
        $row = [
            $this->students->search(fn($s) => $s->id === $student->id) + 1,
            $student->full_name,
            $student->index_number ?? '—',
        ];

        $present = $absent = $late = $excused = 0;
        foreach ($this->dates as $d) {
            $status = $this->map[$student->id][$d] ?? '—';
            $row[]  = $status;
            if ($status === 'P') $present++;
            elseif ($status === 'A') $absent++;
            elseif ($status === 'L') $late++;
            elseif ($status === 'E') $excused++;
        }

        $total   = $present + $absent + $late + $excused;
        $row[]   = $present;
        $row[]   = $absent;
        $row[]   = $late;
        $row[]   = $excused;
        $row[]   = $total > 0 ? round(($present / $total) * 100) . '%' : '—';

        return $row;
    }

    public function styles(Worksheet $sheet): array
    {
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
            3 + $this->dates->count() + 5
        );

        return [
            1 => [
                'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1e40af']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet    = $event->sheet->getDelegate();
                $lastRow  = $this->students->count() + 1;
                $lastCol  = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(
                    3 + $this->dates->count() + 5
                );

                // Freeze header row and first 3 columns
                $sheet->freezePane('D2');

                // Colour-code status cells
                $statusCols  = $this->dates->count();
                $startColIdx = 4; // D
                for ($row = 2; $row <= $lastRow; $row++) {
                    for ($c = 0; $c < $statusCols; $c++) {
                        $col     = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($startColIdx + $c);
                        $cellVal = $sheet->getCell("{$col}{$row}")->getValue();
                        $bg      = match ($cellVal) {
                            'P'     => 'd1fae5',
                            'A'     => 'fee2e2',
                            'L'     => 'fef9c3',
                            'E'     => 'e0e7ff',
                            default => null,
                        };
                        if ($bg) {
                            $sheet->getStyle("{$col}{$row}")
                                ->getFill()->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB($bg);
                        }
                    }
                }

                // Outer border on whole table
                $sheet->getStyle("A1:{$lastCol}{$lastRow}")
                    ->getBorders()->getOutline()
                    ->setBorderStyle(Border::BORDER_THIN);

                // Title row above table
                $sheet->insertNewRowBefore(1, 2);
                $sheet->setCellValue('A1', $this->class->name . ' — Attendance Register — ' . $this->term->name);
                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->getStyle('A1')->applyFromArray([
                    'font'      => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '1e293b']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
                ]);
                $sheet->getRowDimension(1)->setRowHeight(22);
            },
        ];
    }

    public function title(): string
    {
        return substr($this->class->name, 0, 31); // Excel sheet name limit
    }
}
