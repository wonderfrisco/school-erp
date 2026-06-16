<?php
namespace App\Services;

use App\Models\{Student, School, AdmissionLetterTemplate};

class AdmissionLetterService
{
    /** All supported placeholders and their human labels. */
    public static function placeholders(): array
    {
        return [
            '{{student_name}}'     => 'Student Full Name (UPPERCASE)',
            '{{index_number}}'     => 'Index Number',
            '{{programme}}'        => 'Programme',
            '{{class}}'            => 'Class',
            '{{house}}'            => 'House',
            '{{academic_year}}'    => 'Academic Year',
            '{{school_name}}'      => 'School Name (UPPERCASE)',
            '{{headmaster_name}}'  => 'Headmaster / Headmistress Name',
            '{{ref}}'              => 'Reference Number',
            '{{admission_date}}'   => 'Admission / Letter Date',
        ];
    }

    /** Render a body string, replacing all placeholders with real values. */
    public static function render(
        string $body,
        Student $student,
        School  $school,
        string  $academicYear,
        string  $ref
    ): string {
        $admittedAt = $student->admitted_at ?? now();

        $map = [
            '{{student_name}}'    => strtoupper($student->full_name ?? ''),
            '{{index_number}}'    => $student->index_number ?? '',
            '{{programme}}'       => strtoupper($student->program?->name ?? 'GENERAL PROGRAMME'),
            '{{class}}'           => strtoupper($student->class?->name ?? ''),
            '{{house}}'           => strtoupper($student->house?->name ?? ''),
            '{{academic_year}}'   => $academicYear,
            '{{school_name}}'     => strtoupper($school->name ?? ''),
            '{{headmaster_name}}' => strtoupper($school->headmaster_name ?? 'HEADMASTER/HEADMISTRESS'),
            '{{ref}}'             => $ref,
            '{{admission_date}}'  => strtoupper($admittedAt->format('F d, Y')),
        ];

        return str_replace(array_keys($map), array_values($map), $body);
    }

    /** The default body used when a school has not saved their own template. */
    public static function defaultBody(): string
    {
        return '<p>I am pleased to inform you that your ward <b>{{student_name}}</b> with index number <b>{{index_number}}</b> has been offered admission to the <b>{{school_name}}</b> for a 3-year FREE Senior High School programme in <b>{{programme}}</b> for the {{academic_year}} academic year.</p>

<p>Your ward is required to adhere to and obey ALL the rules and regulations of the school and to demonstrate excellent academic performance in all subjects (grades A1 to C6) in all terminal examinations.</p>

<p><i>If you accept this offer, please complete the information below and submit the form to the school to facilitate the admission process.</i></p>

<p>Please attach photocopies of the <b>RESULTS SLIP, BIRTH CERTIFICATE / BAPTISMAL CERTIFICATE / GHANA CARD, NHIS CARD (RENEWED), COMPLETED PLACEMENT FORM AND ENROLMENT FORM</b>, and <b>FOUR (4) PASSPORT SIZE PICTURES</b> of your ward.</p>';
    }

    /** Resolve body+salutation+closing for a school, falling back to defaults. */
    public static function resolveTemplate(int $schoolId): array
    {
        $tpl = AdmissionLetterTemplate::where('school_id', $schoolId)->first();
        return [
            'salutation'  => $tpl?->salutation  ?? 'Dear Parent/Guardian,',
            'body'        => $tpl?->body         ?? self::defaultBody(),
            'closing'     => $tpl?->closing      ?? 'Congratulations!',
            'show_border' => $tpl ? (bool) $tpl->show_border : true,
        ];
    }
}
