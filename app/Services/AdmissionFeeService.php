<?php

namespace App\Services;

use App\Models\AdmissionPayment;
use App\Models\School;
use App\Models\Student;

/**
 * The admission processing fee is set per school (Settings → Admission).
 * 0 means the school charges no fee: students skip the payment step.
 */
class AdmissionFeeService
{
    public function fee(?School $school): float
    {
        return max(0.0, (float) ($school?->admission_fee ?? 0));
    }

    public function isRequired(?School $school): bool
    {
        return $this->fee($school) > 0;
    }

    /** True when the student may continue past the payment step. */
    public function isSettled(Student $student): bool
    {
        $school = $student->relationLoaded('school') ? $student->school : $student->school()->first();

        if (! $this->isRequired($school)) {
            return true;
        }

        return AdmissionPayment::where('student_id', $student->id)->where('status', 'success')->exists();
    }
}
