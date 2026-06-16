<?php
namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UnlockGradesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->user()->can('unlock_grades');
    }

    public function rules(): array
    {
        // Bulk mode sends selections_json instead of class_id
        $isBulk = $this->boolean('_bulk') && $this->filled('selections_json');
        return [
            'class_id'         => $isBulk ? 'nullable' : 'required|exists:classes,id',
            'term_id'          => 'required|exists:terms,id',
            'academic_year_id' => 'required|exists:academic_years,id',
            'justification'    => 'required|string|min:10|max:500',
            'selections_json'  => $isBulk ? 'required|string' : 'nullable|string',
            'subject_ids'      => 'nullable|array',
            'subject_ids.*'    => 'integer|exists:subjects,id',
        ];
    }

    public function messages(): array
    {
        return [
            'justification.min' => 'Please provide a reason for unlocking (at least 10 characters).',
        ];
    }
}
