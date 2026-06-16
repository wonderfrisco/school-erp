<?php
namespace App\Http\Requests\Admin;
use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryIssuanceRequest extends FormRequest {
    public function authorize(): bool { return auth()->user()->can('issue_inventory'); }
    public function rules(): array {
        return [
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'quantity_issued'   => 'required|integer|min:1',
            'recipient_name'    => 'required|string|max:255',
            'recipient_type'    => 'required|in:staff,department,student',
            'recipient_id'      => 'nullable|integer',
            'purpose'           => 'nullable|string|max:500',
            'issued_date'       => 'required|date',
        ];
    }
}
