<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\Grade;
use App\Models\Student;

/**
 * Suggested class-teacher and headmaster remarks from how the student did:
 * average band, change since last term, subjects failed, best / weakest
 * subject and attendance. Teachers still read and edit before saving.
 *
 * Phrases can be overridden per school with the JSON setting
 * `remark_bank` (same shape as self::BANK).
 */
class RemarkSuggestionService
{
    public const BANK = [
        'class_teacher' => [
            'excellent' => [
                'An excellent term. {first} works hard and the results show it.',
                'Outstanding work this term. {first} is a model student in class.',
                'A brilliant performance. {first} is focused, hardworking and well-behaved.',
            ],
            'good' => [
                'A very good term. {first} is hardworking and should keep it up.',
                'Good results. With a little more effort {first} can reach the top.',
                'A commendable performance. {first} participates well in class.',
            ],
            'average' => [
                'A fair term. {first} can do better with more consistent effort.',
                'An average performance. {first} should revise more and ask questions in class.',
                '{first} has the ability to do better and must work more consistently.',
            ],
            'fair' => [
                '{first} passed most subjects but must put in more effort to improve.',
                'A below-average term. {first} needs to be more serious with studies.',
                '{first} must spend more time on private studies and complete all class work.',
            ],
            'weak' => [
                'A weak term. {first} needs extra help and close support at home.',
                '{first} must work much harder. Extra classes and closer supervision are advised.',
                'The results are poor. {first} should seek help from teachers in every weak subject.',
            ],
        ],
        'headmaster' => [
            'excellent' => [
                'An outstanding performance. The school is proud of you.',
                'Excellent results. Keep up this high standard.',
            ],
            'good' => [
                'A very good performance. Keep working hard.',
                'Good work. Aim even higher next term.',
            ],
            'average' => [
                'A fair performance. You can do much better.',
                'Put in more effort next term.',
            ],
            'fair' => [
                'There is room for improvement. Be more focused and committed.',
                'Work harder next term. We expect better results.',
            ],
            'weak' => [
                'A poor performance. Parents should see the class teacher.',
                'You must improve greatly next term. Seek help from your teachers.',
            ],
        ],
        'improved'   => 'A clear improvement on last term.',
        'dropped'    => 'Results have dropped since last term.',
        'weak_in'    => 'Needs more work in {subjects}.',
        'best_in'    => 'Strongest in {subject}.',
        'attendance' => 'Attendance must improve ({pct}% this term).',
    ];

    public function __construct(private StudentProgressService $progress) {}

    /**
     * @return array{class_teacher_remark: string, headmaster_remark: string, band: ?string, average: ?float, trend: ?float, failed: int}
     */
    public function suggest(Student $student, int $termId, int $yearId): array
    {
        $school   = $student->school;
        $passMark = $school?->passMark() ?? 50;
        $bank     = $this->bank($school);

        $grades = Grade::with('subject:id,name')
            ->where('student_id', $student->id)->where('term_id', $termId)->where('academic_year_id', $yearId)
            ->where(fn ($q) => $q->whereNull('subject_remark')->orWhere('subject_remark', '!=', 'Absent'))
            ->get(['id', 'subject_id', 'total_score']);

        if ($grades->isEmpty()) {
            return ['class_teacher_remark' => '', 'headmaster_remark' => '', 'band' => null, 'average' => null, 'trend' => null, 'failed' => 0];
        }

        $avg    = round((float) $grades->avg('total_score'), 1);
        $failed = $grades->filter(fn ($g) => (float) $g->total_score < $passMark)->sortBy('total_score');
        $best   = $grades->sortByDesc('total_score')->first();
        $band   = $this->band($avg, $passMark, $failed->count());
        $trend  = StudentProgressService::trend($this->progress->history($student, $termId, 2));
        $first  = trim(explode(' ', trim((string) $student->full_name))[0] ?? '') ?: 'The student';
        $first  = mb_convert_case(mb_strtolower($first), MB_CASE_TITLE);

        // Same student always gets the same wording; classmates get different ones.
        $pick = fn (array $list) => $list ? $list[$student->id % count($list)] : '';

        $ct = [str_replace('{first}', $first, $pick($bank['class_teacher'][$band] ?? []))];
        if ($trend !== null && $trend >= 5)  $ct[] = $bank['improved'];
        if ($trend !== null && $trend <= -5) $ct[] = $bank['dropped'];
        if ($failed->isNotEmpty()) {
            $names = $failed->take(2)->map(fn ($g) => $g->subject?->name)->filter()->implode(' and ');
            if ($names) $ct[] = str_replace('{subjects}', $names, $bank['weak_in']);
        } elseif ($best && in_array($band, ['good', 'excellent'], true) && $best->subject) {
            $ct[] = str_replace('{subject}', $best->subject->name, $bank['best_in']);
        }

        $att = Attendance::where('student_id', $student->id)->where('term_id', $termId)
            ->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');
        $marked = (int) $att->sum();
        if ($marked >= 10) {
            $pct = (int) round(((int) ($att['present'] ?? 0) + (int) ($att['late'] ?? 0)) / $marked * 100);
            if ($pct < 85) $ct[] = str_replace('{pct}', (string) $pct, $bank['attendance']);
        }

        $hm = $pick($bank['headmaster'][$band] ?? []);

        return [
            'class_teacher_remark' => mb_substr(implode(' ', array_filter($ct)), 0, 500),
            'headmaster_remark'    => mb_substr($hm, 0, 500),
            'band'                 => $band,
            'average'              => $avg,
            'trend'                => $trend,
            'failed'               => $failed->count(),
        ];
    }

    public function band(float $avg, int $passMark, int $failed): string
    {
        return match (true) {
            $avg >= 75 && $failed === 0 => 'excellent',
            $avg >= 65 && $failed === 0 => 'good',
            $avg >= max($passMark, 55)  => 'average',
            $avg >= $passMark - 5       => 'fair',
            default                     => 'weak',
        };
    }

    private function bank($school): array
    {
        $custom = $school?->getSetting('remark_bank');
        if (is_string($custom)) $custom = json_decode($custom, true);
        return is_array($custom) ? array_replace_recursive(self::BANK, $custom) : self::BANK;
    }
}
