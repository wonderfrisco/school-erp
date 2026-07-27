<?php

namespace App\Exports;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\Staff;
use App\Models\Student;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class EmisSchoolProfileSheet implements FromCollection, WithColumnWidths, WithStyles, WithTitle
{
    public function __construct(
        private School $school,
        private ?AcademicYear $academicYear = null
    ) {}

    public function title(): string
    {
        return 'School Profile';
    }

    public function collection(): Collection
    {
        $s = $this->school;

        $studentCount = Student::withoutGlobalScopes()
            ->where('school_id', $s->id)
            ->when($this->academicYear, fn ($q) => $q->where('academic_year_id', $this->academicYear->id))
            ->count();

        $staffCount = Staff::withoutGlobalScopes()
            ->where('school_id', $s->id)
            ->where('status', 'active')
            ->count();

        $teachingCount = Staff::withoutGlobalScopes()
            ->where('school_id', $s->id)
            ->where('status', 'active')
            ->where('employment_type', 'teaching')
            ->count();

        return collect([
            ['School Name',           $s->name],
            ['EMIS Code',             $s->emis_code ?? ''],
            ['GES Region',            $s->ges_region ?? ''],
            ['GES District',          $s->ges_district ?? ''],
            ['GES Circuit',           $s->ges_circuit ?? ''],
            ['Address',               $s->address ?? ''],
            ['Phone',                 $s->phone ?? ''],
            ['Email',                 $s->email ?? ''],
            ['Website',               $s->website ?? ''],
            ['Headmaster',            $s->headmaster_name ?? ''],
            ['School Gender',         ucfirst($s->school_gender ?? '')],
            ['School Status',         ucfirst($s->school_status ?? '')],
            ['Academic Year',         $this->academicYear?->name ?? 'All'],
            ['Total Students',        $studentCount],
            ['Total Staff',           $staffCount],
            ['Teaching Staff',        $teachingCount],
            ['Non-Teaching Staff',    $staffCount - $teachingCount],
            ['Export Generated',      now()->format('d/m/Y H:i')],
        ]);
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            'A' => ['font' => ['bold' => true]],
        ];
    }

    public function columnWidths(): array
    {
        return ['A' => 24, 'B' => 40];
    }
}
