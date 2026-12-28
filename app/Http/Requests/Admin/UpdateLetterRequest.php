<?php
namespace App\Http\Requests\Admin;
use App\Models\Letter;
use Illuminate\Foundation\Http\FormRequest;

class UpdateLetterRequest extends FormRequest {
    public function authorize(): bool { return $this->user()?->can('manage_letters') ?? false; }
    public function rules(): array {
        return [
            'subject'             => 'required|string|max:255',
            'description'         => 'nullable|string',
            'letter_category'     => 'nullable|in:' . implode(',', array_keys(Letter::categories())),
            'status'              => 'required|in:received,under_review,responded,approved,rejected,archived',
            'priority'            => 'required|in:low,normal,high,urgent',
            'assigned_to'         => 'nullable|exists:users,id',
            'related_student_id'  => 'nullable|exists:students,id',
            'related_staff_id'    => 'nullable|exists:staff,id',
            'response_note'       => 'nullable|string',
            'body_html'           => 'nullable|string',
            'notification_method' => 'required|in:sms,email,both,none',
            'confidential'        => 'boolean',
            'sender_name'         => 'sometimes|required|string|max:255',
            'sender_type'         => 'sometimes|required|in:' . implode(',', array_keys(Letter::senderTypes())),
            'sender_phone'        => 'nullable|string|max:20',
            'sender_email'        => 'nullable|email|max:255',
            'sender_address'      => 'nullable|string',
            'received_date'       => 'sometimes|required|date|before_or_equal:today',
            'recalc_sla'          => 'nullable|boolean',
            'attachments'         => 'nullable|array|max:5',
            'attachments.*'       => 'file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];
    }
}
