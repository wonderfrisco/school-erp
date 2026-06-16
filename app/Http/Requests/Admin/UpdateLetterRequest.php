<?php
namespace App\Http\Requests\Admin;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLetterRequest extends FormRequest {
    public function authorize(): bool { return auth()->user()->can('manage_letters'); }
    public function rules(): array {
        return [
            'subject'             => 'required|string|max:255',
            'description'         => 'nullable|string',
            'status'              => 'required|in:received,under_review,responded,approved,rejected,archived',
            'priority'            => 'required|in:low,normal,high,urgent',
            'assigned_to'         => 'nullable|exists:users,id',
            'response_note'       => 'nullable|string',
            'notification_method' => 'required|in:sms,email,both,none',
        ];
    }
}
