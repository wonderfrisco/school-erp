<?php

namespace App\Exports;

use App\Models\Student;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class EmisEnrollmentSheet implements FromCollection, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        private int $schoolId,
        private ?int $academicYearId = null
    ) {}

    public function title(): string
    {
        return 'Enrollment';
    }

    public function headings(): array
    {
        return [
            'Class', 'Programme', 'Male', 'Female', 'Total',
            'Day Students', 'Boarding Students',
        ];
    }

    public function collection(): Collection
    {
        $query = Student::withoutGlobalScopes()
            ->where('school_id', $this->schoolId)
            ->whereNotNull('class_id')
            ->with(['class', 'program']);

        if ($this->academicYearId) {
            $query->where('academic_year_id', $this->academicYearId);
        }

        $students = $query->get();

        return $students
            ->groupBy('class_id')
            ->map(function ($group) {
                $first = $group->first();
                $male = $group->where('gender_id', 1)->count();
                $female = $group->where('gender_id', 2)->count();
                $day = $group->where('status', 'Day')->count();
                $board = $group->where('status', 'Boarding')->count();

                return [
                    'class' => $first->class?->name ?? 'Unknown',
                    'programme' => $first->program?->name ?? '',
                    'male' => $male,
                    'female' => $female,
                    'total' => $male + $female,
                    'day' => $day,
                    'boarding' => $board,
                ];
            })
            ->sortBy('class')
            ->values();
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'DBEAFE']]],
        ];
    }

    public function columnWidths(): array
    {
        return ['A' => 22, 'B' => 22, 'C' => 10, 'D' => 10, 'E' => 10, 'F' => 16, 'G' => 18];
    }
}
