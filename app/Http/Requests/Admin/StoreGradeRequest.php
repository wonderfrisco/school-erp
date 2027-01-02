<?php
namespace App\Http\Requests\Admin;
use Illuminate\Foundation\Http\FormRequest;

class StoreGradeRequest extends FormRequest {
    public function authorize(): bool { return auth()->user()->can('enter_grades'); }

    public function rules(): array
    {
        $school   = current_school();
        $caMax    = $school?->caWeight()   ?? config('school-erp.grading.ca_weight',   30);
        $examMax  = $school?->examWeight() ?? config('school-erp.grading.exam_weight', 70);

        if ($school?->usesAssessmentComponents()) {
            return [
                'class_id'                => 'required|exists:classes,id',
                'subject_id'              => 'required|exists:subjects,id',
                'term_id'                 => 'required|exists:terms,id',
                'academic_year_id'        => 'required|exists:academic_years,id',
                'grades'                  => 'required|array',
                'grades.*.components'     => 'nullable|array',
                'grades.*.components.*'   => 'nullable|numeric|min:0',
                'grades.*.class_score'    => 'nullable|numeric',
                'grades.*.exam_score'     => 'nullable|numeric',
                'grades.*.remark'         => 'nullable|string|max:255',
            ];
        }

        return [
            'class_id'             => 'required|exists:classes,id',
            'subject_id'           => 'required|exists:subjects,id',
            'term_id'              => 'required|exists:terms,id',
            'academic_year_id'     => 'required|exists:academic_years,id',
            'grades'               => 'required|array',
            'grades.*.class_score' => "required|numeric|min:0|max:{$caMax}",
            'grades.*.exam_score'  => "required|numeric|min:0|max:{$examMax}",
            'grades.*.remark'      => 'nullable|string|max:255',
        ];
    }

    public function messages(): array
    {
        $school  = current_school();
        $caMax   = $school?->caWeight()   ?? config('school-erp.grading.ca_weight',   30);
        $examMax = $school?->examWeight() ?? config('school-erp.grading.exam_weight', 70);

        return [
            'grades.*.class_score.max' => "Class score cannot exceed {$caMax}.",
            'grades.*.exam_score.max'  => "Exam score cannot exceed {$examMax}.",
        ];
    }
}
