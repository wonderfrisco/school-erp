<?php
namespace App\Http\Requests\Admin;
use Illuminate\Foundation\Http\FormRequest;

class StoreStudentImportRequest extends FormRequest {
    public function authorize(): bool { return auth()->user()->can('import_students'); }
    public function rules(): array {
        return [
            'excel_file' => 'required|file|mimes:xlsx,xls|max:10240',
        ];
    }
}
