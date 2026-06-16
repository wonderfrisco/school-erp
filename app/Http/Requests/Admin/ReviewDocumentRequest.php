<?php
namespace App\Http\Requests\Admin;
use Illuminate\Foundation\Http\FormRequest;

class ReviewDocumentRequest extends FormRequest {
    public function authorize(): bool { return auth()->user()->can('approve_documents'); }
    public function rules(): array {
        return [
            'action'         => 'required|in:approved,rejected',
            'rejection_note' => 'required_if:action,rejected|nullable|string|max:500',
        ];
    }
}
