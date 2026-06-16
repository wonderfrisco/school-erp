<?php
namespace App\Exports;

use App\Models\Grade;
use Maatwebsite\Excel\Concerns\{FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize};
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ClassResultsExport implements FromCollection, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    public function __construct(
        private int $classId,
        private int $termId,
        private int $yearId
    ) {}

    public function collection()
    {
        return Grade::where('class_id', $this->classId)
            ->where('term_id', $this->termId)
            ->where('academic_year_id', $this->yearId)
            ->with(['student','subject'])
            ->orderBy('student_id')
            ->orderBy('subject_id')
            ->get();
    }

    public function headings(): array
    {
        return ['Student Name','Index Number','Subject','Class Score (30)','Exam Score (70)','Total (100)','Grade','Position','Remark'];
    }

    public function map($grade): array
    {
        return [
            $grade->student?->full_name,
            $grade->student?->index_number,
            $grade->subject?->name,
            $grade->class_score,
            $grade->exam_score,
            $grade->total_score,
            $grade->grade,
            $grade->class_position ?? $grade->position,
            $grade->remark,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true, 'size' => 11]]];
    }
}
