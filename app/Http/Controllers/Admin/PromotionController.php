<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{AcademicYear, SchoolClass};
use App\Services\{AuditService, PromotionService};
use Illuminate\Http\Request;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function __construct(
        private PromotionService $promotion,
        private AuditService $audit,
    ) {}

    public function index(): View
    {
        $this->authorize('promote_students');

        $years = AcademicYear::orderByDesc('start_date')->get();
        $currentYear = AcademicYear::current();
        $classSummary = $currentYear ? $this->promotion->getClassSummary($currentYear->id) : collect();

        return view('admin.promotion.index', compact('years', 'currentYear', 'classSummary'));
    }

    public function preview(Request $request): View
    {
        $this->authorize('promote_students');

        $request->validate([
            'from_year_id' => 'required|exists:academic_years,id',
            'to_year_id' => 'required|exists:academic_years,id|different:from_year_id',
        ]);

        $fromYear = AcademicYear::findOrFail($request->from_year_id);
        $toYear = AcademicYear::findOrFail($request->to_year_id);
        $preview = $this->promotion->getPromotionPreview($fromYear->id, $toYear->id);
        $classes = SchoolClass::where('is_active', true)->orderByRaw("FIELD(level, 'primary','jhs','shs'), level_number ASC")->get();
        $passMark = current_school()?->passMark() ?? 50;

        return view('admin.promotion.preview', compact('fromYear', 'toYear', 'preview', 'classes', 'passMark'));
    }

    public function execute(Request $request)
    {
        $this->authorize('promote_students');

        $request->validate([
            'from_year_id' => 'required|exists:academic_years,id',
            'to_year_id' => 'required|exists:academic_years,id',
            'decisions' => 'required|array',
            'decisions.*.action' => 'required|in:promote,repeat,graduate',
            'decisions.*.class_id' => 'nullable|exists:classes,id',
        ]);

        $result = $this->promotion->executePromotion(
            $request->decisions,
            $request->from_year_id,
            $request->to_year_id
        );

        $this->audit->log('promotion.executed', null, null, [
            'from_year' => $request->from_year_id,
            'to_year' => $request->to_year_id,
            'promoted' => $result['promoted'],
            'repeated' => $result['repeated'],
            'graduated' => $result['graduated'],
        ], "Promotion executed: {$result['promoted']} promoted, {$result['repeated']} repeated, {$result['graduated']} graduated");

        \App\Services\NotificationService::sendToSchoolAdmins('promotion_executed', 'Student Promotion Completed',
            "{$result['promoted']} promoted, {$result['repeated']} repeated, {$result['graduated']} graduated by " . auth()->user()->name . '.',
            ['priority' => 'success', 'module' => 'academics', 'icon' => 'academic']);

        $msg = "{$result['promoted']} promoted, {$result['repeated']} repeated, {$result['graduated']} graduated.";
        if (!empty($result['errors'])) {
            $msg .= ' ' . count($result['errors']) . ' error(s).';
        }

        return redirect()->route('admin.promotion.index')->with('success', $msg);
    }
}
