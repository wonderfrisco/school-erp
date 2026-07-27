<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class StaffImportTemplate implements FromArray, WithColumnWidths, WithHeadings, WithStyles
{
    public function headings(): array
    {
        return [
            'Staff ID',
            'Full Name',
            'Gender',
            'Phone Number',
            'Email',
            'Date of Birth',
            'Ghana Card Number',
            'Employment Type',
            'Department',
            'Specialization',
            'Role',
            'Subject Assignments',
            'Joining Date',
            'Emergency Contact Phone',
            'Address',
        ];
    }

    public function array(): array
    {
        return [
            [
                'GES/2020/04521',           // Staff ID (required — the school's own unique identifier)
                'AKOSUA MENSAH',            // Full Name
                'female',                   // Gender
                '0244123456',               // Phone Number
                'akosua.mensah@example.com', // Email (creates login account when given)
                '1988-04-12',               // Date of Birth
                'GHA-123456789-0',          // Ghana Card Number
                'teaching',                 // Employment Type: teaching | non-teaching
                'Science',                  // Department (must match an existing department name)
                'Chemistry',                // Specialization
                'subject_teacher',          // Role (system role name, e.g. subject_teacher, class_teacher)
                'Chemistry: Form 1A, Form 2B; Integrated Science: Form 1A', // Subject: Class, Class; Subject: Class
                '2020-09-01',               // Joining Date
                '0209876543',               // Emergency Contact Phone
                'House 12, Airport Road, Wa', // Address
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 18, 'B' => 30, 'C' => 10, 'D' => 15, 'E' => 30, 'F' => 15,
            'G' => 20, 'H' => 16, 'I' => 18, 'J' => 18, 'K' => 20, 'L' => 45,
            'M' => 14, 'N' => 22, 'O' => 35,
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 11],
                'fill' => ['fillType' => 'solid', 'color' => ['rgb' => '1E3A5F']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'wrapText' => true],
            ],
            2 => [
                'fill' => ['fillType' => 'solid', 'color' => ['rgb' => 'F0F4FF']],
            ],
        ];
    }
}
