<?php
namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class StudentImportTemplate implements FromArray, WithHeadings, WithStyles, WithColumnWidths
{
    public function headings(): array
    {
        // Exact GES column order from the official template
        return [
            'Index number',
            'Exam year',
            'Name',
            'Gender',
            'Date of birth',
            'Phone Number',
            'Basic School',
            'Region',
            'District',
            'Aggregate',
            'Raw score',
            'Placed School',
            'Placed Program',
            'Placed Residence Type',
        ];
    }

    public function array(): array
    {
        // Sample row matching GES format exactly
        return [
            [
                '000111005225',          // Index number
                '2025',                  // Exam year
                'HAKEEM ARIF MWINIBALLONO', // Name (full name in one column)
                'male',                  // Gender
                '2011-12-16',            // Date of birth
                '0246461575',            // Phone Number
                'NJA DEMONSTRATION JHS', // Basic School
                'Upper West',            // Region
                'Wa Municipal',          // District
                '30',                    // Aggregate
                '300',                   // Raw score
                'GEN. SCI',              // Placed Program
                'Boarding',              // Placed Residence Type
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 18, // Index number
            'B' => 12, // Exam year
            'C' => 35, // Name
            'D' => 10, // Gender
            'E' => 18, // Date of birth
            'F' => 15, // Phone Number
            'G' => 30, // Basic School
            'H' => 18, // Region
            'I' => 20, // District
            'J' => 12, // Aggregate
            'K' => 12, // Raw score
            'L' => 30, // Placed School
            'M' => 20, // Placed Program
            'N' => 22, // Placed Residence Type
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        // Style header row — match GES dark blue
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
