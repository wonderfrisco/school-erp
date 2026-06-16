<?php
namespace App\Services;

use App\Models\Student;
use Illuminate\Support\Facades\DB;

class StudentIdService
{
    /**
     * Generate abbreviation from school name.
     * "Labone Senior High School" → "LSHS"
     */
    public static function schoolAbbreviation(string $schoolName): string
    {
        $words = preg_split('/\s+/', trim($schoolName));
        $abbr  = '';
        foreach ($words as $word) {
            $word = preg_replace('/[^a-zA-Z]/', '', $word);
            if (!empty($word)) {
                $abbr .= strtoupper($word[0]);
            }
        }
        return $abbr ?: 'SCH';
    }

    /**
     * Generate or retrieve the student's ID number.
     * Format: {ABBR}/{YEAR}/{NNNN} e.g. LSHS/2026/0001
     * Sequential per school per year, resets each year.
     */
    public static function generateFor(Student $student): string
    {
        // Already has one — return it
        if (!empty($student->student_id_number)) {
            return $student->student_id_number;
        }

        $school = $student->school;
        $abbr   = self::schoolAbbreviation($school->name ?? 'SCH');
        $year   = date('Y');

        // Lock to prevent race conditions
        return DB::transaction(function () use ($student, $abbr, $year) {
            // Find the highest sequence number this school+year
            $last = Student::where('school_id', $student->school_id)
                ->where('student_id_number', 'like', "{$abbr}/{$year}/%")
                ->lockForUpdate()
                ->orderByDesc('student_id_number')
                ->value('student_id_number');

            if ($last) {
                $lastNum = (int) substr($last, strrpos($last, '/') + 1);
                $next    = $lastNum + 1;
            } else {
                $next = 1;
            }

            $studentId = $abbr . '/' . $year . '/' . str_pad($next, 4, '0', STR_PAD_LEFT);

            // Save to student record
            $student->update(['student_id_number' => $studentId]);

            return $studentId;
        });
    }
}
