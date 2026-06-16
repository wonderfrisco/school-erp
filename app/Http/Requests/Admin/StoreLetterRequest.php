<?php
namespace App\Http\Requests\Admin;
use Illuminate\Foundation\Http\FormRequest;

class StoreLetterRequest extends FormRequest {
    public function authorize(): bool { return auth()->user()->can('manage_letters'); }
    public function rules(): array {
        return [
            'subject'              => 'required|string|max:255',
            'description'          => 'nullable|string',
            'letter_type'          => 'required|in:incoming,outgoing,internal',
            'sender_name'          => 'required|string|max:255',
            'sender_phone'         => 'nullable|string|max:20',
            'sender_email'         => 'nullable|email|max:255',
            'sender_address'       => 'nullable|string',
            'sender_type'          => 'required|in:parent,guardian,student,staff,external_body,government,other',
            'related_student_id'   => 'nullable|exists:students,id',
            'related_staff_id'     => 'nullable|exists:staff,id',
            'received_date'        => 'required|date',
            'assigned_to'          => 'nullable|exists:users,id',
            'priority'             => 'required|in:low,normal,high,urgent',
            'notification_method'  => 'required|in:sms,email,both,none',
            'attachments'          => 'nullable|array|max:5',
            'attachments.*'        => 'file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];
    }
}
