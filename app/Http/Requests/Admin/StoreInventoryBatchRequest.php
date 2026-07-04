<?php
namespace App\Http\Requests\Admin;
use Illuminate\Foundation\Http\FormRequest;

class StoreInventoryBatchRequest extends FormRequest {
    public function authorize(): bool { return auth()->user()->can('receive_inventory'); }
    public function rules(): array {
        return [
            'inventory_item_id' => 'required|exists:inventory_items,id',
            'batch_number'      => 'required|string|max:50',
            'inventory_vendor_id' => 'nullable|exists:inventory_vendors,id',
            'supplier_name'     => 'nullable|string|max:255',
            'supplier_contact'  => 'nullable|string|max:20',
            'quantity_received' => 'required|integer|min:1',
            'unit_cost'         => 'required|numeric|min:0',
            'total_cost'        => 'required|numeric|min:0',
            'received_date'     => 'required|date',
            'expiry_date'       => 'nullable|date|after:today',
            'notes'             => 'nullable|string',
        ];
    }
    public function withValidator($validator): void {
        $validator->after(function($v) {
            $item = \App\Models\InventoryItem::find($this->inventory_item_id);
            if ($item && $item->is_perishable && empty($this->expiry_date)) {
                $v->errors()->add('expiry_date','Expiry date is required for perishable items.');
            }
        });
    }
}
