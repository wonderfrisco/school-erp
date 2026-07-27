<?php

namespace App\Exports;

use App\Models\AcademicYear;
use App\Models\School;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class EmisExport implements WithMultipleSheets
{
    public function __construct(
        private School $school,
        private ?AcademicYear $academicYear = null
    ) {}

    public function sheets(): array
    {
        return [
            new EmisSchoolProfileSheet($this->school, $this->academicYear),
            new EmisEnrollmentSheet($this->school->id, $this->academicYear?->id),
            new EmisStaffSheet($this->school->id),
            new EmisAttendanceSummarySheet($this->school->id, $this->academicYear?->id),
        ];
    }
}
