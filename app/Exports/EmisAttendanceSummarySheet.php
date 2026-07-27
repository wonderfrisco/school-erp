<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class EmisAttendanceSummarySheet implements FromCollection, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    public function __construct(
        private int $schoolId,
        private ?int $academicYearId = null
    ) {}

    public function title(): string
    {
        return 'Attendance Summary';
    }

    public function headings(): array
    {
        return ['Month', 'Total Records', 'Present', 'Absent', 'Late', 'Excused', 'Attendance Rate (%)'];
    }

    public function collection(): Collection
    {
        $rows = DB::table('attendances')
            ->where('school_id', $this->schoolId)
            ->where('attendee_type', 'student')
            ->select(
                DB::raw("DATE_FORMAT(date, '%Y-%m') as month"),
                DB::raw('COUNT(*) as total'),
                DB::raw("SUM(status = 'present') as present"),
                DB::raw("SUM(status = 'absent')  as absent"),
                DB::raw("SUM(status = 'late')     as late"),
                DB::raw("SUM(status = 'excused')  as excused")
            )
            ->groupBy('month')
            ->orderBy('month')
            ->get();

        return $rows->map(function ($row) {
            $rate = $row->total > 0
                ? round(($row->present / $row->total) * 100, 1)
                : 0;

            return [
                date('F Y', strtotime($row->month.'-01')),
                $row->total,
                $row->present,
                $row->absent,
                $row->late,
                $row->excused,
                $rate,
            ];
        });
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'FEF3C7']]],
        ];
    }

    public function columnWidths(): array
    {
        return ['A' => 16, 'B' => 14, 'C' => 10, 'D' => 10, 'E' => 10, 'F' => 10, 'G' => 22];
    }
}
