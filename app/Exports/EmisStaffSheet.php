<?php

namespace App\Exports;

use App\Models\Staff;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class EmisStaffSheet implements FromCollection, WithColumnWidths, WithHeadings, WithStyles, WithTitle
{
    public function __construct(private int $schoolId) {}

    public function title(): string
    {
        return 'Staff';
    }

    public function headings(): array
    {
        return [
            'S/N', 'Full Name', 'Gender', 'Staff Number', 'Specialization',
            'Department', 'Employment Type', 'Status', 'Phone', 'Email',
        ];
    }

    public function collection(): Collection
    {
        return Staff::withoutGlobalScopes()
            ->where('school_id', $this->schoolId)
            ->where('status', 'active')
            ->orderBy('full_name')
            ->get()
            ->values()
            ->map(fn ($s, $i) => [
                $i + 1,
                $s->full_name,
                ucfirst($s->gender ?? ''),
                $s->staff_number ?? '',
                $s->specialization ?? '',
                $s->getRawOriginal('department') ?? '',
                ucwords(str_replace('_', ' ', $s->employment_type ?? '')),
                ucfirst($s->status ?? ''),
                $s->phone_number ?? '',
                $s->email ?? '',
            ]);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'D1FAE5']]],
        ];
    }

    public function columnWidths(): array
    {
        return ['A' => 6, 'B' => 28, 'C' => 10, 'D' => 14, 'E' => 22, 'F' => 20, 'G' => 18, 'H' => 12, 'I' => 22, 'J' => 16];
    }
}
