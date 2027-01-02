<?php

namespace App\Http\Controllers;

use App\Models\Grade;
use App\Models\ReportCard;
use Illuminate\View\View;

/**
 * Public page behind the QR on a report card: shows what the school's
 * records say, so anyone holding a printed card can spot changed marks.
 */
class ReportCardVerifyController extends Controller
{
    public function show(string $code): View
    {
        $code = strtoupper(trim($code));
        $card = preg_match('/^[A-Z0-9]{10,40}$/', $code)
            ? ReportCard::withoutGlobalScopes()->with([
                'student' => fn ($q) => $q->withoutGlobalScopes()->select('id', 'school_id', 'full_name', 'index_number'),
                'student.school:id,name',
                'class' => fn ($q) => $q->withoutGlobalScopes()->select('id', 'name'),
                'term' => fn ($q) => $q->withoutGlobalScopes()->select('id', 'name'),
                'academicYear' => fn ($q) => $q->withoutGlobalScopes()->select('id', 'name'),
            ])->where('verify_code', $code)->first()
            : null;

        if (!$card || !$card->student) {
            return view('public.verify-report-card', ['card' => null]);
        }

        $grades = Grade::withoutGlobalScopes()
            ->with(['subject' => fn ($q) => $q->withoutGlobalScopes()->select('id', 'name')])
            ->where('school_id', $card->school_id)
            ->where('student_id', $card->student_id)
            ->where('term_id', $card->term_id)
            ->where('academic_year_id', $card->academic_year_id)
            ->get(['id', 'subject_id', 'class_id', 'total_score', 'grade', 'subject_remark']);

        $aggs = Grade::withoutGlobalScopes()
            ->where('school_id', $card->school_id)
            ->where('class_id', $card->class_id)
            ->where('term_id', $card->term_id)
            ->where('academic_year_id', $card->academic_year_id)
            ->selectRaw('student_id, SUM(total_score) as agg')
            ->groupBy('student_id')
            ->pluck('agg', 'student_id');
        $mine     = $aggs->get($card->student_id);
        $position = $mine !== null ? $aggs->filter(fn ($a) => $a > $mine)->count() + 1 : null;

        return view('public.verify-report-card', [
            'card'      => $card,
            'grades'    => $grades->sortBy(fn ($g) => $g->subject?->name)->values(),
            'total'     => round((float) $grades->sum('total_score'), 1),
            'average'   => $grades->count() ? round((float) $grades->avg('total_score'), 1) : null,
            'position'  => $position,
            'classSize' => $aggs->count(),
        ]);
    }
}
